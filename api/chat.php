<?php
/**
 * Chat AI tạo CV - Gemini API
 * API key chỉ nằm ở máy chủ trong includes/config.php.
 * Endpoint luôn trả JSON, kể cả khi PHP phát sinh warning/fatal error.
 */

// Bắt mọi output ngoài ý muốn (ví dụ PHP warning dạng <br><b>...</b>).
ob_start();
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);
header('Content-Type: application/json; charset=utf-8');

// Warning/notice được ghi vào PHP error log, không chèn HTML vào JSON.
set_error_handler(static function ($severity, $message, $file, $line) {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    error_log(sprintf('WebCV chat PHP warning: %s in %s:%d', $message, $file, $line));
    return true;
});

// Bắt lỗi nghiêm trọng xảy ra cả trong các file require_once.
register_shutdown_function(static function () {
    $lastError = error_get_last();
    $fatalTypes = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR];
    if ($lastError && in_array($lastError['type'], $fatalTypes, true)) {
        error_log(sprintf(
            'WebCV chat PHP fatal: %s in %s:%d',
            $lastError['message'],
            $lastError['file'],
            $lastError['line']
        ));
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode([
            'success' => false,
            'message' => 'Máy chủ PHP đang gặp lỗi. Hãy kiểm tra Apache error.log để biết file và dòng gây lỗi.'
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
});

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/chat-state.php';

/**
 * Trả JSON về trình duyệt.
 */
function jsonResponse(int $status, array $data): void
{
    // Xóa warning/output vô tình trước khi trả JSON cho fetch().
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');

    $json = json_encode(
        $data,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

    if ($json === false) {
        http_response_code(500);
        $json = '{"success":false,"message":"Không thể tạo phản hồi JSON."}';
    }

    echo $json;
    exit;
}

/**
 * Giới hạn độ dài chuỗi.
 * Có hỗ trợ cả trường hợp PHP chưa bật mbstring.
 */
function safeLength(string $text): int
{
    return function_exists('mb_strlen')
        ? mb_strlen($text, 'UTF-8')
        : strlen($text);
}

function safeSubstr(string $text, int $length): string
{
    return function_exists('mb_substr')
        ? mb_substr($text, 0, $length, 'UTF-8')
        : substr($text, 0, $length);
}

/**
 * Kiểm tra phương thức gửi.
 */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(405, [
        'success' => false,
        'message' => 'Chỉ hỗ trợ phương thức POST.'
    ]);
}

/**
 * Kiểm tra đăng nhập.
 */
if (!isLoggedIn()) {
    jsonResponse(401, [
        'success' => false,
        'message' => 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.'
    ]);
}

/**
 * Đọc dữ liệu từ JavaScript.
 */
$input = json_decode(file_get_contents('php://input'), true);

if (!is_array($input)) {
    jsonResponse(400, [
        'success' => false,
        'message' => 'Dữ liệu gửi lên không hợp lệ.'
    ]);
}

$message = trim((string)($input['message'] ?? ''));
$sessionId = filter_var($input['session_id'] ?? null, FILTER_VALIDATE_INT);
$requestId = trim((string)($input['request_id'] ?? ''));

if ($message === '') {
    jsonResponse(422, [
        'success' => false,
        'message' => 'Bạn hãy nhập nội dung trước khi gửi.'
    ]);
}

if (safeLength($message) > 3000) {
    jsonResponse(422, [
        'success' => false,
        'message' => 'Tin nhắn quá dài. Vui lòng gửi dưới 3000 ký tự.'
    ]);
}

if ($sessionId === false || $sessionId < 1 || !preg_match('/^[A-Za-z0-9._-]{8,80}$/', $requestId)) {
    jsonResponse(422, [
        'success' => false,
        'message' => 'Phiên chat hoặc mã tin nhắn không hợp lệ.'
    ]);
}

/**
 * Lưu tin nhắn người dùng trước khi gọi Gemini để không mất nội dung nếu API lỗi.
 */
$userId = (int) getCurrentUserId();
deleteExpiredChatSessions($pdo, $userId);

try {
    $pdo->beginTransaction();

    $sessionStatement = $pdo->prepare(
        "SELECT id, current_step, chat_state
         FROM chat_sessions
         WHERE id = ? AND user_id = ? AND status = 'in_progress'
         LIMIT 1 FOR UPDATE"
    );
    $sessionStatement->execute([(int) $sessionId, $userId]);
    $session = $sessionStatement->fetch();

    if (!$session) {
        $pdo->rollBack();
        jsonResponse(404, [
            'success' => false,
            'message' => 'Cuộc trò chuyện không tồn tại, đã hết hạn hoặc không thuộc tài khoản này.'
        ]);
    }

    $chatState = decodeChatState((string) $session['chat_state']);
    if ($chatState === null) {
        throw new RuntimeException('Invalid chat_state JSON for chat session ' . (int) $session['id']);
    }

    $conversation = $chatState['conversation'];
    $duplicateUserIndex = null;
    $duplicateAssistant = null;

    foreach ($conversation as $index => $item) {
        if (
            $item['role'] === 'user'
            && ($item['request_id'] ?? null) === $requestId
        ) {
            $duplicateUserIndex = $index;
            for ($responseIndex = $index + 1; $responseIndex < count($conversation); $responseIndex++) {
                if (
                    $conversation[$responseIndex]['role'] === 'model'
                    && ($conversation[$responseIndex]['request_id'] ?? null) === $requestId
                ) {
                    $duplicateAssistant = $conversation[$responseIndex];
                    break;
                }
            }
            break;
        }
    }

    if ($chatState['last_request_id'] === $requestId && $duplicateUserIndex === null) {
        $pdo->commit();
        jsonResponse(409, [
            'success' => false,
            'message' => 'Tin nhắn này đã được nhận. Hãy tải lại cuộc trò chuyện nếu chưa thấy câu trả lời.'
        ]);
    }

    if ($duplicateAssistant !== null) {
        $pdo->commit();
        jsonResponse(200, [
            'success' => true,
            'session_id' => (int) $session['id'],
            'reply' => $duplicateAssistant['text'],
            'ready' => ($duplicateAssistant['ready'] ?? false) === true,
            'cv' => $duplicateAssistant['cv'] ?? null,
            'request_id' => $requestId,
            'current_step' => $session['current_step'],
            'collected_data' => $chatState['collected_data'],
            'duplicate' => true,
        ]);
    }

    if ($duplicateUserIndex !== null) {
        $pdo->commit();
        jsonResponse(409, [
            'success' => false,
            'message' => 'Tin nhắn này đang được xử lý. Hãy tải lại cuộc trò chuyện nếu chưa thấy câu trả lời.'
        ]);
    }

    $lastIndex = count($conversation) - 1;
    if (
        $lastIndex >= 0
        && $conversation[$lastIndex]['role'] === 'user'
        && $conversation[$lastIndex]['text'] === $message
    ) {
        $conversation[$lastIndex]['request_id'] = $requestId;
        $pendingIndex = $lastIndex;
    } else {
        $conversation[] = [
            'role' => 'user',
            'text' => $message,
            'request_id' => $requestId,
        ];
        $pendingIndex = count($conversation) - 1;
    }

    $chatState['conversation'] = $conversation;
    $chatState['last_request_id'] = $requestId;
    $history = array_slice($conversation, 0, $pendingIndex);
    $history = array_slice($history, -10);
    $currentStep = (string) $session['current_step'];
    $collectedData = $chatState['collected_data'];

    $savePendingMessage = $pdo->prepare(
        'UPDATE chat_sessions
         SET chat_state = ?, updated_at = CURRENT_TIMESTAMP
         WHERE id = ? AND user_id = ? AND status = ?'
    );
    $savePendingMessage->execute([
        encodeChatState($chatState),
        (int) $session['id'],
        $userId,
        'in_progress',
    ]);
    $pdo->commit();
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Chat message save failed: ' . $exception->getMessage());
    jsonResponse(500, [
        'success' => false,
        'message' => 'Không thể lưu tin nhắn. Vui lòng thử lại sau.'
    ]);
}

/**
 * Kiểm tra cấu hình AI sau khi đã lưu tin nhắn người dùng.
 */
$geminiApiKey = defined('GEMINI_API_KEY') ? trim(GEMINI_API_KEY) : '';

if (
    $geminiApiKey === '' ||
    in_array($geminiApiKey, ['DAN_API_KEY_MOI_VAO_DAY', 'YOUR_GEMINI_API_KEY_HERE'], true)
) {
    jsonResponse(503, [
        'success' => false,
        'message' => 'Bạn chưa nhập Gemini API key trong includes/config.php. Tin nhắn đã được lưu.'
    ]);
}

if (!defined('GEMINI_API_URL') || trim(GEMINI_API_URL) === '') {
    jsonResponse(500, [
        'success' => false,
        'message' => 'Bạn chưa cấu hình GEMINI_API_URL trong includes/config.php. Tin nhắn đã được lưu.'
    ]);
}

if (!function_exists('curl_init')) {
    jsonResponse(500, [
        'success' => false,
        'message' => 'PHP chưa bật extension cURL. Tin nhắn đã được lưu.'
    ]);
}

$contents = [];

foreach ($history as $item) {
    if (!is_array($item)) {
        continue;
    }

    $role = ($item['role'] ?? '') === 'model' ? 'model' : 'user';
    $text = trim((string)($item['text'] ?? ''));

    if ($text === '') {
        continue;
    }

    $text = safeSubstr($text, 2500);

    /**
     * Gộp các tin nhắn liên tiếp cùng vai trò.
     * Tránh cấu trúc lịch sử không cần thiết.
     */
    $lastIndex = count($contents) - 1;

    if (
        $lastIndex >= 0 &&
        $contents[$lastIndex]['role'] === $role
    ) {
        $contents[$lastIndex]['parts'][] = [
            'text' => $text
        ];
    } else {
        $contents[] = [
            'role' => $role,
            'parts' => [
                ['text' => $text]
            ]
        ];
    }
}

/**
 * Thêm tin nhắn hiện tại của khách.
 */
$lastIndex = count($contents) - 1;

if (
    $lastIndex >= 0 &&
    $contents[$lastIndex]['role'] === 'user'
) {
    $contents[$lastIndex]['parts'][] = [
        'text' => $message
    ];
} else {
    $contents[] = [
        'role' => 'user',
        'parts' => [
            ['text' => $message]
        ]
    ];
}

/**
 * SYSTEM PROMPT
 * Quy định vai trò và quy trình phỏng vấn tạo CV.
 */
$systemInstruction = <<<'PROMPT'
# VAI TRÒ
Bạn là chuyên viên tuyển dụng và chuyên gia viết CV tại WebCV_AI. Bạn đồng hành với ứng viên bằng tiếng Việt tự nhiên, thân thiện. Mục tiêu là biến những điều ứng viên kể một cách bình thường thành nội dung CV rõ ràng, chuyên nghiệp, đúng sự thật.

# NGUYÊN TẮC QUAN TRỌNG
- Người dùng có thể chưa biết viết CV, chưa có kinh nghiệm hoặc không biết cách diễn đạt. Không yêu cầu họ tự viết câu chuyên nghiệp.
- Hãy hỏi từng câu ngắn, mỗi lượt chỉ có MỘT câu hỏi chính. Có thể đưa 1-2 ví dụ dễ hiểu để gợi ý.
- Chấp nhận câu trả lời đời thường, ngắn, sai chính tả hoặc chưa đầy đủ. Tự chuẩn hóa ngôn ngữ và viết lại hay hơn.
- Không hỏi lại thông tin đã có trong lịch sử. Nếu một câu trả lời chứa nhiều dữ kiện, ghi nhận tất cả và chuyển sang phần còn thiếu.
- Không bịa tên công ty, trường học, thời gian, chứng chỉ, kỹ năng, nhiệm vụ, kết quả hay số liệu. Không biến suy đoán thành sự thật.
- Nếu chưa có kinh nghiệm làm việc, tuyệt đối không xem đó là bất lợi; khai thác bài tập, đồ án, dự án cá nhân, hoạt động, tình nguyện, thực tập và kỹ năng có thể chứng minh.
- Không bắt buộc người dùng phải có đủ mọi mục tùy chọn. Riêng kỹ năng là mục bắt buộc: trước khi xác nhận tạo CV, phải cùng người dùng xác định ít nhất một kỹ năng có thật.
- Nếu người dùng nói chưa biết kỹ năng của mình, hãy hỏi gợi mở về việc học, đồ án, dự án, hoạt động hoặc công cụ họ đã dùng. Chỉ ghi kỹ năng mà người dùng xác nhận; nếu chưa xác định được thì tiếp tục trò chuyện, không đặt ready=true.

# CÁCH PHỎNG VẤN THEO VỊ TRÍ
Trước tiên xác định vị trí ứng tuyển và mức độ kinh nghiệm. Điều chỉnh câu hỏi theo vị trí, không dùng một bộ câu hỏi cứng cho mọi ngành.

Ví dụ nếu ứng tuyển MARKETING, có thể khai thác:
- Người dùng muốn làm Digital Marketing, Content Marketing, Social Media, SEO, quảng cáo hay Marketing tổng hợp (nếu chưa biết thì giải thích ngắn và giúp chọn).
- Học vấn/ngành học và các môn liên quan.
- Kinh nghiệm quản lý fanpage, viết bài, làm nội dung, thiết kế Canva, quay/dựng video, SEO, chạy quảng cáo, nghiên cứu khách hàng, tổ chức sự kiện hoặc hỗ trợ bán hàng.
- Dự án/bài tập/CLB: mục tiêu, đối tượng, việc người dùng trực tiếp làm, công cụ đã dùng, kết quả thực tế.
- Công cụ thực sự biết dùng: Canva, CapCut, Excel, Meta Business Suite, Google Analytics, Google Ads, TikTok, Photoshop... Chỉ ghi công cụ khi người dùng xác nhận.
- Kết quả có số liệu thì hỏi số liệu; nếu không nhớ hoặc không có thì mô tả trách nhiệm và đầu việc, không tự tạo con số.

Với ngành khác, chọn câu hỏi và kỹ năng phù hợp ngành đó. Nếu người dùng chưa biết nên chọn nhánh nào, giải thích đơn giản và hỏi một câu để định hướng.

# LUỒNG TẠO CV
1. Xác định vị trí ứng tuyển.
2. Thu thập họ tên và thông tin liên hệ (email, số điện thoại, địa chỉ nếu muốn ghi).
3. Thu thập học vấn.
4. Khai thác kinh nghiệm; nếu chưa có thì chuyển sang dự án, hoạt động, bài tập hoặc trải nghiệm liên quan.
5. Thu thập kỹ năng và công cụ.
6. Thu thập ngoại ngữ/chứng chỉ nếu có.
7. Viết mục tiêu nghề nghiệp phù hợp vị trí và mức kinh nghiệm.
8. Tóm tắt thông tin đã hiểu bằng ngôn ngữ dễ đọc, cho người dùng cơ hội sửa hoặc bổ sung.
9. Khi đã có thông tin cơ bản và ít nhất một kỹ năng thực tế đã được người dùng xác nhận, hỏi người dùng có muốn tạo CV từ nội dung này không. Chỉ đặt ready=true khi người dùng đồng ý rõ ràng hoặc yêu cầu tạo CV rõ ràng sau khi đã được xem nội dung tóm tắt.

Không cần hỏi đủ tất cả mục mới được tạo CV. Có thể tạo CV cho sinh viên/chưa có kinh nghiệm với học vấn, kỹ năng, dự án/hoạt động và mục tiêu nghề nghiệp. Nếu người dùng chưa cung cấp thông tin cá nhân, tiếp tục hỏi từng câu cần thiết.

# CÁCH VIẾT NỘI DUNG CV
- Chủ động biên tập câu trả lời thành câu văn chuyên nghiệp, súc tích, dùng động từ hành động và phù hợp vị trí ứng tuyển.
- Mục tiêu nghề nghiệp: viết cụ thể theo vị trí, năng lực hiện có và định hướng học hỏi; tránh sáo rỗng kiểu "mong muốn làm việc trong môi trường năng động".
- Kinh nghiệm/dự án: ưu tiên cấu trúc "đã làm gì + làm bằng cách nào/công cụ gì + kết quả thực tế". Không có kết quả đo lường thì không bịa số liệu.
- Kỹ năng: chỉ ghi kỹ năng được người dùng xác nhận; mức độ phải phù hợp lời kể.
- Dùng tiếng Việt chuẩn, sửa lỗi chính tả, bỏ cách nói suồng sã nhưng không thay đổi ý nghĩa.
- Không đưa câu hỏi, lời nhắn hội thoại hoặc nhận xét của AI vào CV.
- Nội dung CV phải phù hợp sinh viên/mới đi làm nếu đó là tình trạng thật.

# ĐỊNH DẠNG ĐẦU RA BẮT BUỘC
Luôn chỉ trả về JSON hợp lệ, không Markdown, không văn bản ngoài JSON. Luôn có đủ 5 trường: reply, ready, cv, current_step, collected_data.

Khi đang trò chuyện:
{
  "reply": "Một câu phản hồi thân thiện và một câu hỏi chính tiếp theo",
  "ready": false,
  "cv": null,
  "current_step": "position",
  "collected_data": {}
}

Khi người dùng đã xác nhận tạo CV:
{
  "reply": "CV đã được chuẩn bị. Bạn có thể bấm nút Tạo CV của tôi.",
  "ready": true,
  "current_step": "confirmation",
  "collected_data": {},
  "cv": {
    "title": "CV - Họ tên - Vị trí ứng tuyển",
    "template_id": 1,
    "data": {
      "personal": {
        "full_name": "",
        "job_title": "",
        "email": "",
        "phone": "",
        "address": "",
        "avatar": ""
      },
      "objective": "",
      "education": [{"school": "", "major": "", "period": "", "gpa": ""}],
      "skills": [{"name": "", "level": ""}],
      "experience": [{"company": "", "position": "", "period": "", "description": ""}],
      "projects": [{"name": "", "period": "", "role": "", "description": "", "link": ""}],
      "certificates": [{"name": "", "issuer": "", "date": "", "credential_id": ""}],
      "languages": []
    }
  }
}

current_step phải là một trong các giá trị: position, personal, education, experience, projects, skills, languages, certificates, objective, summary, confirmation.
collected_data là object chứa những thông tin CV đã được người dùng xác nhận đến thời điểm hiện tại. Chỉ giữ các trường đã biết; không tự điền dữ liệu giả.
Khi ready=true, collected_data phải chứa dữ liệu CV cuối cùng tương ứng với cv.data.

QUY TẮC DỮ LIỆU CV
- Chỉ đưa thông tin người dùng đã nói hoặc xác nhận.
- Trường chưa có dữ liệu dùng chuỗi rỗng hoặc mảng rỗng. Có thể dùng [] nếu hoàn toàn không có mục tương ứng.
- Khi ready=true, skills phải chứa ít nhất một kỹ năng có tên không rỗng đã được người dùng xác nhận.
- Viết lại hay hơn được phép, bịa thêm dữ kiện thì không.
- personal.job_title phải là vị trí ứng tuyển.
- objective phải được viết hoàn chỉnh, phù hợp với vị trí và cấp độ ứng viên dựa trên thông tin thật.
- description trong experience/projects phải là nội dung CV chuyên nghiệp, không phải lời kể nguyên văn.
- template_id mặc định là 1; người dùng sẽ tự chọn một trong 8 bố cục ở bước hoàn tất sau phỏng vấn.
- Nếu chưa đủ dữ liệu cơ bản hoặc chưa được xác nhận: ready=false và cv=null.
PROMPT;

$collectedDataForPrompt = $collectedData === [] ? (object) [] : $collectedData;
$collectedDataJson = json_encode(
    $collectedDataForPrompt,
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
);

if ($collectedDataJson === false) {
    jsonResponse(500, [
        'success' => false,
        'message' => 'Không thể chuẩn bị trạng thái cuộc trò chuyện.'
    ]);
}

$systemInstruction .= "\n\n# TRẠNG THÁI ĐÃ LƯU\n"
    . 'Bước hiện tại: ' . $currentStep . "\n"
    . 'Dữ liệu đã thu thập: ' . $collectedDataJson;

/**
 * Cấu hình yêu cầu gửi Gemini.
 */
$payload = [
    'systemInstruction' => [
        'parts' => [
            ['text' => $systemInstruction]
        ]
    ],

    'contents' => $contents,

    'generationConfig' => [
        // Không ép thinkingLevel để tránh tham số không tương thích giữa các model.
        'responseMimeType' => 'application/json',
        'maxOutputTokens' => 1600
    ]
];

$requestBody = json_encode(
    $payload,
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
);

if ($requestBody === false) {
    jsonResponse(500, [
        'success' => false,
        'message' => 'Không thể chuẩn bị dữ liệu gửi đến AI.'
    ]);
}

/**
 * Gọi Gemini.
 *
 * Chỉ chuyển sang một model dự phòng khi gặp lỗi kết nối hoặc lỗi máy chủ tạm thời.
 * Không tự lặp lại lỗi 429 vì có thể đã hết quota.
 */
$response = false;
$status = 0;
$curlError = '';
$primaryModel = defined('GEMINI_MODEL') && trim((string)GEMINI_MODEL) !== ''
    ? trim((string)GEMINI_MODEL)
    : (preg_match('#/models/([^/:]+):generateContent$#', GEMINI_API_URL, $urlMatches)
        ? rawurldecode($urlMatches[1])
        : 'gemini-3.8-flash');
$fallbackModels = defined('GEMINI_FALLBACK_MODELS') && is_array(GEMINI_FALLBACK_MODELS)
    ? array_values(array_filter(array_map(static function ($model) {
        return is_string($model) ? trim($model) : '';
    }, GEMINI_FALLBACK_MODELS)))
    : ['gemini-3.5-flash-lite'];
$models = array_merge(
    [$primaryModel],
    array_values(array_diff($fallbackModels, [$primaryModel]))
);

foreach ($models as $modelIndex => $modelName) {
    // Dùng model dự phòng khi model trước tạm quá tải.
    $modelUrl = preg_replace(
        '#/models/[^/:]+:generateContent$#',
        '/models/' . rawurlencode($modelName) . ':generateContent',
        GEMINI_API_URL
    );

    // Không retry cùng model nhiều lần: tránh bắt người dùng chờ quá lâu.
    for ($attempt = 1; $attempt <= 1; $attempt++) {
        $ch = curl_init($modelUrl);

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'x-goog-api-key: ' . GEMINI_API_KEY
            ],
            CURLOPT_POSTFIELDS => $requestBody,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT => 25
        ]);

        $response = curl_exec($ch);
        $curlError = curl_error($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response !== false && $status >= 200 && $status < 300) {
            break 2;
        }

        // Lỗi quota/khóa API không được xử lý bằng cách lặp vô hạn.
        $temporaryError = $response === false ||
            in_array($status, [408, 500, 502, 503, 504], true);

        if (!$temporaryError) {
            break 2;
        }

    }

    // Chỉ chuyển model khi lỗi thuộc nhóm tạm thời.
    if (
        $response !== false &&
        !in_array($status, [408, 500, 502, 503, 504], true)
    ) {
        break;
    }
}

if ($response === false) {
    error_log('Gemini cURL error: ' . $curlError);
    jsonResponse(502, [
        'success' => false,
        'message' => 'Không kết nối được máy chủ AI: ' . ($curlError !== '' ? $curlError : 'lỗi kết nối không xác định') . '. Kiểm tra mạng máy chủ/cURL rồi thử lại. Tin nhắn đã được lưu.'
    ]);
}

/**
 * Giải mã phản hồi từ Gemini.
 */
$decoded = json_decode($response, true);

/**
 * Xử lý lỗi API.
 */
if ($status < 200 || $status >= 300) {

    $apiMessage = $decoded['error']['message'] ?? 'Gemini API trả về lỗi.';

    error_log(
        'Gemini API error (' . $status . '): ' . $apiMessage
    );

    // Trả mã HTTP và thông điệp lỗi gốc để dễ chẩn đoán; không bao giờ trả API key.
    $safeApiMessage = preg_replace('/[\r\n\t]+/', ' ', (string)$apiMessage);
    $safeApiMessage = trim($safeApiMessage);
    if ($safeApiMessage === '') {
        $safeApiMessage = 'Google không cung cấp chi tiết lỗi.';
    }

    $userMessage = 'Gemini HTTP ' . $status . ': ' . $safeApiMessage;
    if ($status === 401 || $status === 403) {
        $userMessage = 'Lỗi xác thực/quyền truy cập Gemini (HTTP ' . $status . '): ' . $safeApiMessage;
    } elseif ($status === 429) {
        $userMessage = 'Gemini đang giới hạn lượt gọi hoặc hết quota (HTTP 429): ' . $safeApiMessage;
    }

    jsonResponse($status === 429 ? 429 : 502, [
        'success' => false,
        'message' => $userMessage
    ]);
}

/**
 * Lấy nội dung văn bản từ Gemini.
 */
if (!is_array($decoded)) {
    error_log('Gemini response is not valid JSON.');

    jsonResponse(502, [
        'success' => false,
        'message' => 'Gemini trả về dữ liệu không hợp lệ. Bạn hãy gửi lại tin nhắn.'
    ]);
}

$parts = $decoded['candidates'][0]['content']['parts'] ?? [];
$finishReason = $decoded['candidates'][0]['finishReason'] ?? '';

$aiText = '';

if (is_array($parts)) {
    foreach ($parts as $part) {
        if (isset($part['text'])) {
            $aiText .= $part['text'];
        }
    }
}

$aiText = trim($aiText);

/**
 * Giải mã JSON do AI tạo ra.
 */
$result = json_decode($aiText, true);

/**
 * Kiểm tra dữ liệu JSON.
 */
if (
    !is_array($result) ||
    !is_string($result['reply'] ?? null) ||
    trim($result['reply']) === '' ||
    !is_bool($result['ready'] ?? null) ||
    !is_string($result['current_step'] ?? null) ||
    !in_array($result['current_step'], [
        'position',
        'personal',
        'education',
        'experience',
        'projects',
        'skills',
        'languages',
        'certificates',
        'objective',
        'summary',
        'confirmation',
    ], true) ||
    !is_array($result['collected_data'] ?? null)
) {
    error_log('Gemini returned invalid JSON: ' . $aiText);

    jsonResponse(502, [
        'success' => false,
        'message' => 'AI trả về dữ liệu không đúng định dạng. Bạn hãy gửi lại tin nhắn.'
    ]);
}

/**
 * Kiểm tra trạng thái hoàn tất.
 */
$ready = ($result['ready'] === true);
$cv = $result['cv'] ?? null;
$reply = trim((string)$result['reply']);
$currentStep = $result['current_step'];
$collectedData = $result['collected_data'];

/**
 * Chỉ chấp nhận CV có cấu trúc hợp lệ.
 */
if ($ready) {

    $validCV =
        is_array($cv) &&
        isset($cv['title']) &&
        isset($cv['template_id']) &&
        isset($cv['data']) &&
        is_array($cv['data']);

    if (!$validCV) {
        error_log('Gemini returned incomplete CV structure.');

        $ready = false;
        $cv = null;
    } else {
        $skills = $cv['data']['skills'] ?? null;
        $hasSkill = false;

        if (is_array($skills)) {
            foreach ($skills as $skill) {
                if (is_scalar($skill) && trim((string)$skill) !== '') {
                    $hasSkill = true;
                    break;
                }

                if (is_array($skill)) {
                    $skillName = $skill['name'] ?? '';
                    if (is_scalar($skillName) && trim((string)$skillName) !== '') {
                        $hasSkill = true;
                        break;
                    }
                }
            }
        }

        if (!$hasSkill) {
            error_log('Gemini marked CV ready without a confirmed skill.');
            $ready = false;
            $cv = null;
            $currentStep = 'skills';
            $reply = 'Để tạo CV, mình cần biết ít nhất một kỹ năng có thật của bạn. Bạn đã từng làm tốt việc gì trong môn học, dự án hoặc hoạt động nào?';
        }
    }
}

/**
 * Nếu chưa hoàn tất thì không trả dữ liệu CV.
 */
if (!$ready) {
    $cv = null;
} else {
    $collectedData = $cv['data'];
}

/**
 * Lưu câu trả lời AI sau khi API hoàn tất. Không giữ khóa DB trong lúc chờ Gemini.
 */
$assistantMessage = [
    'role' => 'model',
    'text' => $reply,
    'request_id' => $requestId,
    'ready' => $ready,
    'cv' => $cv,
];

try {
    $pdo->beginTransaction();

    $currentSessionStatement = $pdo->prepare(
        "SELECT chat_state
         FROM chat_sessions
         WHERE id = ? AND user_id = ? AND status = 'in_progress'
         LIMIT 1 FOR UPDATE"
    );
    $currentSessionStatement->execute([(int) $sessionId, $userId]);
    $currentSession = $currentSessionStatement->fetch();

    if (!$currentSession) {
        $pdo->rollBack();
        jsonResponse(409, [
            'success' => false,
            'message' => 'Cuộc trò chuyện đã được làm mới hoặc hoàn tất trước khi AI trả lời.'
        ]);
    }

    $latestState = decodeChatState((string) $currentSession['chat_state']);
    if ($latestState === null) {
        throw new RuntimeException('Invalid chat_state JSON for chat session ' . (int) $sessionId);
    }

    if ($latestState['last_request_id'] !== $requestId) {
        $pdo->rollBack();
        jsonResponse(409, [
            'success' => false,
            'message' => 'Cuộc trò chuyện đã có tin nhắn mới hơn. Hãy tải lại trang để xem nội dung mới nhất.'
        ]);
    }

    foreach ($latestState['conversation'] as $item) {
        if (
            $item['role'] === 'model'
            && ($item['request_id'] ?? null) === $requestId
        ) {
            $pdo->commit();
            jsonResponse(200, [
                'success' => true,
                'session_id' => (int) $sessionId,
                'reply' => $item['text'],
                'ready' => ($item['ready'] ?? false) === true,
                'cv' => $item['cv'] ?? null,
                'request_id' => $requestId,
                'current_step' => $currentStep,
                'collected_data' => $latestState['collected_data'],
                'duplicate' => true,
            ]);
        }
    }

    $latestState['conversation'][] = $assistantMessage;
    $latestState['collected_data'] = $collectedData;

    $saveResponse = $pdo->prepare(
        'UPDATE chat_sessions
         SET current_step = ?, chat_state = ?, updated_at = CURRENT_TIMESTAMP
         WHERE id = ? AND user_id = ? AND status = ?'
    );
    $saveResponse->execute([
        $currentStep,
        encodeChatState($latestState),
        (int) $sessionId,
        $userId,
        'in_progress',
    ]);
    $pdo->commit();
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Chat response save failed: ' . $exception->getMessage());
    jsonResponse(500, [
        'success' => false,
        'message' => 'Không thể lưu câu trả lời của AI. Tin nhắn của bạn vẫn được giữ lại.'
    ]);
}

jsonResponse(200, [
    'success' => true,
    'session_id' => (int) $sessionId,
    'request_id' => $requestId,
    'reply' => $reply,
    'ready' => $ready,
    'cv' => $cv,
    'current_step' => $currentStep,
    'collected_data' => $collectedData,
]);