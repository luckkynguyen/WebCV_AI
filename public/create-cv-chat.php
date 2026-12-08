<?php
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
<script src="js/chat.js?v=3"></script>
</body>
</html>
