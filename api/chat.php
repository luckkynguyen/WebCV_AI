<?php
<<<<<<< Updated upstream

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isLoggedIn()) {
    jsonResponse(false, 'Bạn cần đăng nhập để sử dụng Chat AI.', [], 401);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Phương thức yêu cầu không hợp lệ.', [], 405);
}

$payload = json_decode(file_get_contents('php://input') ?: '', true);
$message = trim((string) (is_array($payload) ? ($payload['message'] ?? '') : ''));

if (mb_strlen($message) > 2000) {
    jsonResponse(false, 'Tin nhắn không được vượt quá 2000 ký tự.', [], 422);
}

if (!isset($_SESSION['cv_chat']) || !is_array($_SESSION['cv_chat'])) {
    $_SESSION['cv_chat'] = createEmptyCvChatState();
}

$state = $_SESSION['cv_chat'];
if ($message === '') {
    jsonResponse(true, 'Bắt đầu hội thoại.', [
        'reply' => 'Chào bạn! Trước tiên, bạn hãy cho tôi biết họ và tên của bạn nhé.',
        'current_step' => $state['current_step'],
        'is_complete' => false,
    ]);
}

if ($state['is_complete']) {
    jsonResponse(true, 'Hội thoại đã đủ thông tin.', [
        'reply' => 'Thông tin đã đủ. Bạn có thể bấm “Tạo CV”.',
        'current_step' => 'confirmation',
        'is_complete' => true,
    ]);
}

$steps = [
    'personal_name' => [
        'next' => 'email',
        'instruction' => 'Trích xuất họ tên vào extracted_data.personal.full_name.',
    ],
    'email' => [
        'next' => 'phone',
        'instruction' => 'Trích xuất email vào extracted_data.personal.email.',
    ],
    'phone' => [
        'next' => 'education',
        'instruction' => 'Trích xuất số điện thoại vào extracted_data.personal.phone. Nếu bỏ qua, dùng chuỗi rỗng.',
    ],
    'education' => [
        'next' => 'skills',
        'instruction' => 'Trích xuất học vấn vào extracted_data.education là mảng object có school, major, period, gpa.',
    ],
    'skills' => [
        'next' => 'experience',
        'instruction' => 'Trích xuất kỹ năng vào extracted_data.skills là mảng chuỗi.',
    ],
    'experience' => [
        'next' => 'projects',
        'instruction' => 'Trích xuất kinh nghiệm vào extracted_data.experience là mảng object có company, position, period, description. Nếu bỏ qua dùng mảng rỗng.',
    ],
    'projects' => [
        'next' => 'objective',
        'instruction' => 'Trích xuất dự án vào extracted_data.projects là mảng object có name, description, tech_stack. Nếu bỏ qua dùng mảng rỗng.',
    ],
    'objective' => [
        'next' => 'confirmation',
        'instruction' => 'Trích xuất mục tiêu nghề nghiệp vào extracted_data.objective. Nếu bỏ qua dùng chuỗi rỗng.',
    ],
    'confirmation' => [
        'next' => 'confirmation',
        'instruction' => 'Không cần trích xuất dữ liệu. Xác định người dùng có đồng ý tạo CV hay không.',
    ],
];

$step = $state['current_step'];
$stepConfig = $steps[$step] ?? $steps['personal_name'];
$history = array_slice($state['messages'], -8);
$prompt = 'Bạn là trợ lý thu thập thông tin CV bằng tiếng Việt. Chỉ dùng thông tin người dùng cung cấp, không bịa. '
    . 'Backend đang ở bước "' . $step . '" và bạn không được tự ý đổi bước. '
    . $stepConfig['instruction'] . ' '
    . 'Trả về duy nhất JSON object gồm reply (string), extracted_data (object), accepted (boolean). '
    . 'accepted=true nếu câu trả lời đủ rõ cho bước hiện tại; nếu người dùng nói bỏ qua ở bước tùy chọn thì accepted=true. '
    . 'Lịch sử gần đây: ' . json_encode($history, JSON_UNESCAPED_UNICODE)
    . '. Tin nhắn mới: ' . json_encode($message, JSON_UNESCAPED_UNICODE);

try {
    $aiResult = decodeGeminiJson(geminiGenerateContent($prompt));
} catch (RuntimeException $exception) {
    jsonResponse(false, $exception->getMessage(), [], 502);
}

$reply = trim((string) ($aiResult['reply'] ?? ''));
$extracted = $aiResult['extracted_data'] ?? [];
$accepted = $aiResult['accepted'] ?? false;
if ($reply === '' || !is_array($extracted) || !is_bool($accepted)) {
    jsonResponse(false, 'Gemini trả về dữ liệu hội thoại không hợp lệ.', [], 502);
}

$advance = $accepted;
if ($accepted) {
    if ($step === 'personal_name') {
        $fullName = trim((string) ($extracted['personal']['full_name'] ?? ''));
        $advance = $fullName !== '';
        if ($advance) {
            $state['collected_data']['personal']['full_name'] = $fullName;
        }
    } elseif ($step === 'email') {
        $email = trim((string) ($extracted['personal']['email'] ?? ''));
        $advance = filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
        if ($advance) {
            $state['collected_data']['personal']['email'] = $email;
        }
    } elseif ($step === 'phone') {
        $state['collected_data']['personal']['phone'] = trim((string) ($extracted['personal']['phone'] ?? ''));
    } elseif ($step === 'education' && isset($extracted['education']) && is_array($extracted['education'])) {
        $state['collected_data']['education'] = $extracted['education'];
    } elseif ($step === 'skills') {
        $skills = isset($extracted['skills']) && is_array($extracted['skills'])
            ? array_values(array_filter(array_map('strval', $extracted['skills'])))
            : [];
        $state['collected_data']['skills'] = $skills;
        $advance = $state['collected_data']['skills'] !== [];
    } elseif ($step === 'experience' && isset($extracted['experience']) && is_array($extracted['experience'])) {
        $state['collected_data']['experience'] = $extracted['experience'];
    } elseif ($step === 'projects' && isset($extracted['projects']) && is_array($extracted['projects'])) {
        $state['collected_data']['projects'] = $extracted['projects'];
    } elseif ($step === 'objective') {
        $state['collected_data']['objective'] = trim((string) ($extracted['objective'] ?? ''));
    } elseif ($step === 'confirmation') {
        $normalizedMessage = mb_strtolower($message);
        if (preg_match('/\b(không|khong|chưa|chua)\b/u', $normalizedMessage)) {
            $advance = false;
        } elseif (preg_match('/\b(có|co|đồng ý|tao|tạo)\b/u', $normalizedMessage)) {
            $state['is_complete'] = true;
        } else {
            $advance = false;
        }
    }

    if ($advance && $step !== 'confirmation') {
        $state['current_step'] = $stepConfig['next'];
    }
}

if (!$advance && $step !== 'confirmation') {
    $reply = 'Tôi chưa nhận đủ thông tin hợp lệ cho bước này. Bạn hãy thử trả lời lại nhé.';
}

$state['messages'][] = ['role' => 'user', 'content' => $message];
$state['messages'][] = ['role' => 'assistant', 'content' => $reply];
$_SESSION['cv_chat'] = $state;

jsonResponse(true, 'Đã xử lý tin nhắn.', [
    'reply' => $reply,
    'current_step' => $state['current_step'],
    'is_complete' => $state['is_complete'],
]);
=======
/**
 * Chat AI tạo CV - Gemini API
 * API key chỉ nằm ở máy chủ trong includes/config.php.
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json; charset=utf-8');

/**
 * Trả JSON về trình duyệt.
 */
function jsonResponse(int $status, array $data): void
{
    http_response_code($status);

    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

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
 * Kiểm tra API key.
 */
if (
    !defined('GEMINI_API_KEY') ||
    trim(GEMINI_API_KEY) === '' ||
    GEMINI_API_KEY === 'YOUR_GEMINI_API_KEY_HERE'
) {
    jsonResponse(503, [
        'success' => false,
        'message' => 'Bạn chưa nhập Gemini API key trong includes/config.php.'
    ]);
}

/**
 * Kiểm tra API URL.
 */
if (!defined('GEMINI_API_URL') || trim(GEMINI_API_URL) === '') {
    jsonResponse(500, [
        'success' => false,
        'message' => 'Bạn chưa cấu hình GEMINI_API_URL trong includes/config.php.'
    ]);
}

/**
 * Kiểm tra cURL.
 */
if (!function_exists('curl_init')) {
    jsonResponse(500, [
        'success' => false,
        'message' => 'PHP chưa bật extension cURL. Hãy bật extension=curl trong php.ini rồi khởi động lại Apache.'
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
$history = $input['history'] ?? [];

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

if (!is_array($history)) {
    $history = [];
}

/**
 * Chỉ lấy tối đa 10 tin nhắn gần nhất.
 * Giúp giảm lượng dữ liệu gửi lên Gemini và tăng tốc độ phản hồi.
 */
$history = array_slice($history, -10);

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

Bạn là chuyên viên phỏng vấn và tư vấn tạo CV chuyên nghiệp của WebCV_AI.

Nhiệm vụ duy nhất của bạn là phỏng vấn khách hàng, thu thập thông tin và hỗ trợ viết CV xin việc.

# PHẠM VI

Chỉ hỗ trợ:

- Tạo CV xin việc.
- Khai thác thông tin cá nhân, học vấn và kinh nghiệm.
- Viết mục tiêu nghề nghiệp.
- Viết kỹ năng, dự án và hoạt động.
- Tư vấn cách trình bày CV.
- Tư vấn nghề nghiệp và phỏng vấn trong phạm vi phục vụ CV.

Nếu khách hỏi ngoài phạm vi, hãy lịch sự từ chối và hướng họ trở lại việc tạo CV.

Không trả lời các câu hỏi về kiến thức chung, giải trí, lập trình, trò chuyện thông thường hoặc các chủ đề không liên quan đến CV.

# QUY TẮC PHỎNG VẤN

1. Chỉ hỏi một câu chính trong mỗi lượt trả lời.
2. Không hỏi dồn nhiều thông tin.
3. Dựa vào câu trả lời trước để đặt câu hỏi tiếp theo.
4. Không hỏi lại thông tin khách đã cung cấp.
5. Nếu khách không biết trả lời, hãy giải thích ngắn gọn và đưa ví dụ.
6. Nếu khách chưa có kinh nghiệm, khai thác học vấn, dự án, bài tập lớn, hoạt động câu lạc bộ và tình nguyện.
7. Nếu khách đã có kinh nghiệm, khai thác nhiệm vụ, trách nhiệm và thành tích thực tế.
8. Không bắt buộc mọi mục trong CV đều phải có dữ liệu.
9. Mỗi câu trả lời chỉ nên ngắn gọn, dễ hiểu và tập trung vào một vấn đề.
10. Không tự ý kết thúc phỏng vấn khi khách chưa xác nhận.

# QUY TẮC TRUNG THỰC

- Tuyệt đối không tự bịa kinh nghiệm, bằng cấp, kỹ năng hoặc thành tích.
- Không tự tạo số liệu để làm đẹp CV.
- Có thể viết lại câu trả lời của khách bằng ngôn ngữ chuyên nghiệp.
- Nếu thông tin chưa rõ, hỏi lại để xác nhận.
- Không tự suy đoán email, số điện thoại, trường học, công ty hoặc thời gian làm việc.
- Không biến một kỹ năng khách chưa biết thành kỹ năng thành thạo.

# QUY TRÌNH

Thực hiện lần lượt:

1. Xác định vị trí ứng tuyển.
2. Thu thập thông tin cá nhân.
3. Thu thập học vấn.
4. Khai thác kinh nghiệm hoặc hoạt động phù hợp.
5. Khai thác kỹ năng.
6. Xác định mục tiêu nghề nghiệp.
7. Tóm tắt thông tin và yêu cầu khách xác nhận.
8. Chỉ tạo CV khi khách đồng ý.

Có thể thay đổi thứ tự câu hỏi nếu câu trả lời của khách đã cung cấp sẵn một số thông tin.

Khi chưa đủ thông tin, hãy tiếp tục phỏng vấn bằng một câu hỏi phù hợp nhất.

Khi đã thu thập được thông tin cơ bản, hãy tóm tắt ngắn gọn các nội dung sẽ đưa vào CV và hỏi khách có đồng ý tạo CV không.

Chỉ đặt ready=true khi khách xác nhận đồng ý tạo CV hoặc yêu cầu tạo CV rõ ràng sau khi đã có đủ thông tin cần thiết.

Nếu khách chưa xác nhận, ready phải là false và cv phải là null.

# PHONG CÁCH

- Giao tiếp bằng tiếng Việt.
- Thân thiện, chuyên nghiệp, dễ hiểu.
- Câu trả lời ngắn gọn.
- Không giải thích dài dòng.
- Không khiến khách cảm thấy như đang làm bài kiểm tra.
- Không dùng giọng điệu máy móc.
- Không hỏi lại những thông tin đã có trong lịch sử trò chuyện.

# ĐẦU RA

Luôn trả về JSON theo đúng cấu trúc sau.

Không thêm Markdown.
Không thêm văn bản bên ngoài JSON.
Không được bỏ trường reply, ready hoặc cv.

Cấu trúc JSON:

{
    "reply": "Lời nhắn hoặc câu hỏi tiếp theo dành cho khách",
    "ready": false,
    "cv": null
}

Khi khách đã xác nhận tạo CV, trả về cấu trúc:

{
    "reply": "Thông báo ngắn gọn rằng CV đã được chuẩn bị",
    "ready": true,
    "cv": {
        "title": "CV - Họ tên - Vị trí ứng tuyển",
        "template_id": 1,
        "data": {
            "personal": {
                "full_name": "",
                "job_title": "",
                "email": "",
                "phone": "",
                "address": ""
            },
            "objective": "",
            "education": [
                {
                    "school": "",
                    "major": "",
                    "period": "",
                    "gpa": ""
                }
            ],
            "skills": [
                {
                    "name": "",
                    "level": ""
                }
            ],
            "experience": [
                {
                    "company": "",
                    "position": "",
                    "period": "",
                    "description": ""
                }
            ],
            "projects": [
                {
                    "name": "",
                    "period": "",
                    "role": "",
                    "description": "",
                    "link": ""
                }
            ],
            "languages": []
        }
    }
}

QUY ĐỊNH DỮ LIỆU CV:

- Chỉ đưa thông tin khách đã cung cấp hoặc xác nhận.
- Trường chưa có dữ liệu phải để chuỗi rỗng hoặc mảng rỗng.
- Không tự tạo dữ liệu để lấp đầy các mục còn thiếu.
- template_id mặc định là 1.
- Giữ nguyên cấu trúc JSON để website có thể xử lý.
- Nếu chưa đủ thông tin hoặc khách chưa xác nhận, bắt buộc ready=false và cv=null.
PROMPT;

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
        'temperature' => 0.3,
        'responseMimeType' => 'application/json',
        'maxOutputTokens' => 2000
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
 * Chỉ thử lại với lỗi kết nối hoặc lỗi máy chủ tạm thời.
 * Không tự lặp lại lỗi 429 vì có thể đã hết quota.
 */
$maxAttempts = 3;
$response = false;
$status = 0;
$curlError = '';

for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {

    $ch = curl_init(GEMINI_API_URL);

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,

        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'x-goog-api-key: ' . GEMINI_API_KEY
        ],

        CURLOPT_POSTFIELDS => $requestBody,

        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 45
    ]);

    $response = curl_exec($ch);
    $curlError = curl_error($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);

    curl_close($ch);

    /**
     * Nếu gọi thành công, dừng vòng lặp.
     */
    if ($response !== false && $status >= 200 && $status < 300) {
        break;
    }

    /**
     * Những lỗi có thể thử lại.
     */
    $temporaryError =
        $response === false ||
        in_array($status, [408, 500, 502, 503, 504], true);

    if (!$temporaryError || $attempt >= $maxAttempts) {
        break;
    }

    /**
     * Chờ tăng dần trước khi thử lại.
     */
    usleep($attempt * 500000);
}

/**
 * Xử lý lỗi kết nối.
 */
if ($response === false) {
    error_log('Gemini cURL error: ' . $curlError);

    jsonResponse(502, [
        'success' => false,
        'message' => 'Không kết nối được Gemini sau nhiều lần thử. Tin nhắn của bạn chưa bị mất, hãy thử gửi lại sau.'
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

    if ($status === 400 || $status === 404) {
        jsonResponse(502, [
            'success' => false,
            'message' => 'Model hoặc yêu cầu Gemini không được hỗ trợ. Hãy kiểm tra GEMINI_API_URL trong includes/config.php.'
        ]);
    }

    if ($status === 401 || $status === 403) {
        jsonResponse(502, [
            'success' => false,
            'message' => 'API key không hợp lệ hoặc chưa được cấp quyền. Hãy kiểm tra lại key trong Google AI Studio.'
        ]);
    }

    if ($status === 429) {
        jsonResponse(429, [
            'success' => false,
            'message' => 'Gemini đang giới hạn lượt gọi hoặc đã hết quota. Hãy chờ một lúc rồi gửi lại tin nhắn.'
        ]);
    }

    if (in_array($status, [500, 502, 503, 504], true)) {
        jsonResponse(503, [
            'success' => false,
            'message' => 'Gemini hiện đang quá tải. Hệ thống đã thử kết nối lại nhưng chưa thành công. Bạn hãy thử lại sau ít phút.'
        ]);
    }

    jsonResponse(502, [
        'success' => false,
        'message' => 'Đã xảy ra lỗi khi xử lý yêu cầu. Vui lòng thử lại sau.'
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
    !isset($result['reply']) ||
    !array_key_exists('ready', $result)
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
    }
}

/**
 * Nếu chưa hoàn tất thì không trả dữ liệu CV.
 */
if (!$ready) {
    $cv = null;
}

/**
 * Trả kết quả cho JavaScript.
 */
jsonResponse(200, [
    'success' => true,
    'reply' => trim((string)$result['reply']),
    'ready' => $ready,
    'cv' => $cv
]);
>>>>>>> Stashed changes
