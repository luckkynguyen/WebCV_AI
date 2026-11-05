<?php
<<<<<<< Updated upstream

require_once __DIR__ . '/../includes/auth.php';

requireLogin();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tạo CV với Chat AI - CVAI</title>
    <style>
        body { max-width: 900px; margin: 0 auto; padding: 24px; font-family: Arial, sans-serif; background: #f6f7fb; color: #20212a; }
        .chat { background: #fff; border-radius: 12px; padding: 20px; }
        #messages { min-height: 420px; max-height: 60vh; overflow-y: auto; padding: 8px; background: #f8f9fc; border-radius: 8px; }
        .message { max-width: 80%; margin: 10px 0; padding: 10px 14px; border-radius: 12px; white-space: pre-wrap; line-height: 1.5; }
        .assistant { background: #eef0ff; color: #303d9e; }
        .user { margin-left: auto; background: #303d9e; color: #fff; }
        .composer { display: flex; gap: 8px; margin-top: 14px; }
        .composer input { flex: 1; padding: 12px; border: 1px solid #bbb; border-radius: 8px; }
        button { border: 0; border-radius: 8px; padding: 11px 16px; cursor: pointer; }
        #send-button { background: #303d9e; color: #fff; }
        #create-button { display: none; margin-top: 14px; background: #198754; color: #fff; }
        #status { min-height: 22px; margin: 10px 0; font-weight: 600; }
        .back { display: inline-block; margin-bottom: 16px; color: #303d9e; }
        @media (max-width: 600px) { .composer { flex-direction: column; } .message { max-width: 92%; } }
    </style>
</head>
<body>
    <p><a class="back" href="dashboard.php">← Về dashboard</a></p>
    <h1>Tạo CV với Chat AI</h1>
    <p>AI sẽ hỏi từng bước. Bạn có thể nói “bỏ qua” ở phần không muốn cung cấp.</p>

    <section class="chat">
        <div id="messages" aria-live="polite"></div>
        <p id="status" role="alert"></p>
        <form id="chat-form" class="composer">
            <input id="message-input" maxlength="2000" placeholder="Nhập câu trả lời..." autocomplete="off">
            <button id="send-button" type="submit">Gửi</button>
        </form>
        <button id="create-button" type="button">Tạo CV</button>
    </section>
    <script src="js/chat.js?v=1"></script>
=======
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
require_once __DIR__ . '/../includes/db.php';
$userStmt = $pdo->prepare('SELECT full_name FROM users WHERE id = ? LIMIT 1');
$userStmt->execute([getCurrentUserId()]);
$chatUser = $userStmt->fetch();
$displayName = $chatUser['full_name'] ?? 'bạn';
?>
<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Tạo CV với AI | CVAI</title>
<link rel="stylesheet" href="css/app-consistent.css">
<link rel="stylesheet" href="css/polish-effects.css?v=2">
<link rel="stylesheet" href="css/global-font-fix.css?v=2">
<link rel="stylesheet" href="css/chat.css?v=1">
</head>
<body>
<?php require __DIR__ . '/partials/sidebar.php'; ?>
<main class="main chat-main">
  <header class="chat-page-heading">
    <div><span class="eyebrow">CVAI ASSISTANT</span><h1>Tạo CV cùng trợ lý AI</h1><p>Bạn chỉ cần trò chuyện, AI sẽ giúp bạn viết CV chuyên nghiệp.</p></div>
    <a class="back-link" href="dashboard.php">← Dashboard</a>
  </header>
  <section class="chat-shell">
    <div class="chat-top">
      <div class="bot-avatar">✦</div>
      <div><strong>Trợ lý CVAI</strong><span><i></i> Sẵn sàng hỗ trợ bạn</span></div>
      <button type="button" id="resetChat" class="reset-chat">Làm mới cuộc trò chuyện</button>
    </div>
    <div class="chat-messages" id="chatMessages" aria-live="polite">
      <div class="message-row bot-row"><div class="message-avatar">✦</div><div class="message-bubble"><strong>Xin chào <?= htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8') ?>!</strong><p>Mình sẽ hỏi bạn từng chút một để tạo CV. Bạn không cần biết cách viết CV, chỉ cần kể thông tin thật của mình nhé.</p><p>Đầu tiên, bạn muốn ứng tuyển vị trí công việc nào?</p></div></div>
    </div>
    <div class="chat-footer">
      <div class="chat-hint">Không cần viết hay — cứ trả lời tự nhiên như đang trò chuyện.</div>
      <form id="chatForm" class="chat-input-row">
        <textarea id="chatInput" rows="1" maxlength="3000" placeholder="Nhập câu trả lời của bạn..." required></textarea>
        <button id="sendButton" type="submit" aria-label="Gửi tin nhắn">➤</button>
      </form>
      <div class="chat-disclaimer">AI có thể hỗ trợ diễn đạt, nhưng sẽ không tự tạo thêm kinh nghiệm hoặc bằng cấp không có thật.</div>
    </div>
  </section>
</main>
<script src="js/chat.js?v=1"></script>
>>>>>>> Stashed changes
</body>
</html>
