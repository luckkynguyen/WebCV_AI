<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
  header('Location: dashboard.php#my-cvs');
  exit;
}
$stmt = $pdo->prepare('SELECT c.*, t.name AS template_name FROM cvs c LEFT JOIN templates t ON t.id=c.template_id WHERE c.id=? AND c.user_id=? LIMIT 1');
$stmt->execute([$id, getCurrentUserId()]);
$cv = $stmt->fetch();
if (!$cv) {
  http_response_code(404);
  exit('Không tìm thấy CV hoặc bạn không có quyền truy cập.');
}
$data = json_decode($cv['data'], true) ?: [];
$personal = $data['personal'] ?? [];
$templateName = $cv['template_name'] ?? 'Modern';
$layout = strtolower(str_replace(' ', '-', $templateName));
$allowedLayouts = ['modern', 'professional', 'simple', 'creative', 'student', 'executive', 'elegant', 'ats-friendly'];
if (!in_array($layout, $allowedLayouts, true)) $layout = 'modern';
function ph($value): string
{
  return htmlspecialchars(is_scalar($value) ? (string)$value : '', ENT_QUOTES, 'UTF-8');
}
function hasValue($value): bool
{
  return !($value === null || $value === '' || $value === []);
}
function itemRows($items, $kind = ''): string
{
  if (!is_array($items)) return '';
  $html = '';
  foreach ($items as $item) {
    if (is_scalar($item)) {
      $html .= '<li>' . ph($item) . '</li>';
      continue;
    }
    if (!is_array($item)) continue;
    $hasContent = false;
    foreach ($item as $candidate) {
      if (is_scalar($candidate) && trim((string)$candidate) !== '') {
        $hasContent = true;
        break;
      }
    }
    if (!$hasContent) continue;
    $title = $item['position'] ?? $item['name'] ?? $item['school'] ?? $item['company'] ?? $item['major'] ?? '';
    $subtitle = $item['major'] ?? $item['company'] ?? $item['issuer'] ?? $item['organization'] ?? '';
    $period = $item['period'] ?? $item['date'] ?? $item['issued_at'] ?? $item['year'] ?? '';
    $html .= '<div class="entry">';
    if ($title !== '') $html .= '<div class="entry-heading"><strong>' . ph($title) . '</strong>' . ($period !== '' ? '<span>' . ph($period) . '</span>' : '') . '</div>';
    if ($subtitle !== '' && $subtitle !== $title) $html .= '<div class="entry-subtitle">' . ph($subtitle) . '</div>';
    foreach ($item as $key => $value) {
      if ($key === 'tech_stack') {
        $technologies = is_array($value) ? $value : [$value];
        $technologies = array_values(array_filter(array_map(
          static fn($technology) => is_scalar($technology) ? trim((string)$technology) : '',
          $technologies
        )));
        if ($technologies !== []) {
          $html .= '<p><span class="entry-label">Công nghệ:</span> ' . ph(implode(', ', $technologies)) . '</p>';
        }
        continue;
      }
      if (!is_scalar($value) || trim((string)$value) === '' || in_array($key, ['position', 'name', 'school', 'company', 'major', 'period', 'date', 'issued_at', 'year', 'issuer', 'organization'], true)) continue;
      $label = ucfirst(str_replace('_', ' ', $key));
      $html .= '<p>' . (in_array($key, ['description', 'details', 'role', 'gpa', 'credential_id', 'link'], true) ? '<span class="entry-label">' . ph($label) . ':</span> ' : '') . ph($value) . '</p>';
    }
    $html .= '</div>';
  }
  if ($html === '') return '';
  return '<div class="entries">' . $html . '</div>';
}
function sectionBlock($key, $value, $labels): string
{
  if (!hasValue($value)) return '';
  $label = $labels[$key] ?? ucfirst(str_replace('_', ' ', $key));
  if (is_array($value)) {
    if ($key === 'skills' || $key === 'languages') {
      $bits = [];
      foreach ($value as $item) {
        if (is_scalar($item)) $bits[] = (string)$item;
        elseif (is_array($item)) $bits[] = trim((string)($item['name'] ?? '') . (!empty($item['level']) ? ' · ' . $item['level'] : ''));
      }
      $content = '<div class="chips">' . implode('', array_map(fn($v) => '<span class="chip">' . ph($v) . '</span>', array_filter($bits))) . '</div>';
    } else $content = itemRows($value, $key);
  } else $content = '<p class="plain-text">' . nl2br(ph($value)) . '</p>';
  if ($content === '') return '';
  return '<section class="cv-section"><h2>' . ph($label) . '</h2>' . $content . '</section>';
}
$labels = ['objective' => 'Mục tiêu nghề nghiệp', 'education' => 'Học vấn', 'experience' => 'Kinh nghiệm làm việc', 'skills' => 'Kỹ năng', 'languages' => 'Ngôn ngữ', 'projects' => 'Dự án', 'certificates' => 'Chứng chỉ', 'awards' => 'Giải thưởng', 'activities' => 'Hoạt động'];
$avatar = trim((string)($personal['avatar'] ?? ''));
$avatarUrl = (preg_match('#^uploads/avatars/user-' . (int)getCurrentUserId() . '-[a-f0-9]+\.(jpg|png|webp)$#', $avatar) && is_file(__DIR__ . '/' . $avatar)) ? $avatar : '';
$name = $data['personal']['full_name'] ?? 'Người dùng';

$firstLetter = function_exists('mb_substr')
    ? mb_substr((string)$name, 0, 1, 'UTF-8')
    : substr((string)$name, 0, 1);
$contact = array_filter([$personal['email'] ?? '', $personal['phone'] ?? '', $personal['address'] ?? ''], fn($v) => trim((string)$v) !== '');
$name = $personal['full_name'] ?? $cv['title'];
$job = $personal['job_title'] ?? '';
$objective = sectionBlock('objective', $data['objective'] ?? '', $labels);
$education = sectionBlock('education', $data['education'] ?? [], $labels);
$experience = sectionBlock('experience', $data['experience'] ?? [], $labels);
$skills = sectionBlock('skills', $data['skills'] ?? [], $labels);
$languages = sectionBlock('languages', $data['languages'] ?? [], $labels);
$projects = sectionBlock('projects', $data['projects'] ?? [], $labels);
$certificates = sectionBlock('certificates', $data['certificates'] ?? [], $labels);
$awards = sectionBlock('awards', $data['awards'] ?? [], $labels);
$activities = sectionBlock('activities', $data['activities'] ?? [], $labels);
$photo = $avatarUrl !== '' ? '<img class="profile-photo" src="' . ph($avatarUrl) . '" alt="Ảnh đại diện">' : '<div class="profile-placeholder">' . ph($firstLetter) . '</div>';
$contactHtml = implode(' <span>•</span> ', array_map('ph', $contact));
?>
<!doctype html>
<html lang="vi">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= ph($cv['title']) ?> | CVAI</title>
  <link rel="stylesheet" href="css/app-consistent.css">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" media="screen">
  <style>
    * {
      box-sizing: border-box
    }

    body {
      margin: 0;
      background: #eef1f6;
      color: #273044;
      font-family: Inter, Arial, sans-serif
    }

    .main {
      margin-left: 245px;
      padding: 28px
    }

    .top {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 16px;
      flex-wrap: wrap;
      max-width: 1050px;
      margin: 0 auto 18px
    }

    .top h1 {
      margin: 0;
      font-size: 23px
    }

    .actions {
      display: flex;
      gap: 9px;
      flex-wrap: wrap
    }

    .btn {
      border: 0;
      border-radius: 10px;
      padding: 11px 15px;
      background: #635bff;
      color: white;
      text-decoration: none;
      font-weight: 700;
      cursor: pointer
    }

    .btn.secondary {
      background: #e9eaff;
      color: #5148d8
    }

    .sheet {
      --accent: #315c85;
      --accent-soft: #eaf0f6;
      background: #fff;
      color: #283244;
      max-width: 850px;
      min-height: 1100px;
      margin: 0 auto;
      padding: 54px 58px;
      box-shadow: 0 16px 45px #17213a18;
      overflow: hidden
    }

    .profile-photo,
    .profile-placeholder {
      width: 112px;
      height: 112px;
      border-radius: 50%;
      object-fit: cover;
      display: block;
      background: #dfe7f1;
      color: var(--accent);
      font-size: 42px;
      font-weight: 800;
      display: flex;
      align-items: center;
      justify-content: center;
      flex-shrink: 0
    }

    .profile-photo {
      display: block
    }

    .cv-name {
      font-size: 34px;
      line-height: 1.12;
      margin: 0 0 7px;
      font-weight: 800;
      letter-spacing: -.7px
    }

    .cv-job {
      font-size: 15px;
      font-weight: 700;
      color: var(--accent);
      margin: 0 0 12px
    }

    .contact {
      font-size: 11px;
      line-height: 1.8;
      color: #667085;
      overflow-wrap: anywhere
    }

    .contact span {
      padding: 0 5px;
      color: var(--accent)
    }

    .cv-section {
      margin-top: 23px;
      break-inside: avoid
    }

    .cv-section h2 {
      font-size: 13px;
      text-transform: uppercase;
      letter-spacing: 1.35px;
      color: var(--accent);
      padding-bottom: 7px;
      border-bottom: 1.5px solid var(--accent);
      margin: 0 0 11px
    }

    .plain-text,
    .entry p {
      font-size: 12px;
      line-height: 1.65;
      margin: 5px 0;
      white-space: pre-wrap
    }

    .entry {
      margin: 0 0 13px;
      break-inside: avoid
    }

    .entry-heading {
      display: flex;
      justify-content: space-between;
      gap: 12px;
      align-items: baseline;
      font-size: 12px
    }

    .entry-heading strong {
      font-size: 13px
    }

    .entry-heading span {
      font-size: 10px;
      color: #7b8495;
      white-space: nowrap
    }

    .entry-subtitle {
      font-size: 11px;
      color: #687386;
      font-style: italic;
      margin-top: 3px
    }

    .entry-label {
      font-weight: 700;
      color: #49546a
    }

    .chips {
      display: flex;
      flex-wrap: wrap;
      gap: 6px
    }

    .chip {
      display: inline-block;
      background: var(--accent-soft);
      color: var(--accent);
      padding: 5px 9px;
      border-radius: 5px;
      font-size: 11px
    }

    .cv-columns {
      display: grid;
      grid-template-columns: 1fr 1.65fr;
      gap: 30px
    }

    .cv-sidebar {
      background: var(--accent-soft);
      padding: 28px 23px;
      margin: -54px 0 -54px -58px;
      min-height: 1100px
    }

    .modern {
      display: grid;
      grid-template-columns: 245px 1fr;
      padding: 0
    }

    .modern .cv-sidebar {
      margin: 0;
      min-height: 1100px
    }

    .modern .cv-main {
      padding: 48px 42px
    }

    .cv-sidebar .cv-section h2 {
      border-color: var(--accent);
    }

    .modern .cv-sidebar .cv-name {
      font-size: 25px
    }

    .cv-main {
      min-width: 0
    }

    .cv-sidebar .profile-photo,
    .cv-sidebar .profile-placeholder {
      margin: 0 auto 22px
    }

    .cv-sidebar .contact {
      display: grid;
      gap: 5px
    }

    .cv-sidebar .contact span {
      display: none
    }

    .cv-sidebar .cv-name {
      font-size: 25px;
      overflow-wrap: anywhere
    }

    .cv-sidebar .cv-job {
      font-size: 12px
    }

    .cv-header {
      display: flex;
      align-items: center;
      gap: 25px;
      padding-bottom: 22px;
      border-bottom: 3px solid var(--accent)
    }

    .cv-header .profile-photo,
    .cv-header .profile-placeholder {
      width: 100px;
      height: 100px
    }

    .cv-header-copy {
      flex: 1
    }

    .professional {
      --accent: #203e5d;
      --accent-soft: #edf2f7;
      border-top: 12px solid #203e5d
    }

    .professional .cv-header {
      background: #203e5d;
      color: white;
      margin: -54px -58px 25px;
      padding: 38px 58px;
      border: 0
    }

    .professional .cv-header .cv-job,
    .professional .cv-header .contact {
      color: #e5edf6
    }

    .professional .cv-header .profile-photo,
    .professional .cv-header .profile-placeholder {
      border: 4px solid #fff
    }

    .professional .cv-section h2 {
      letter-spacing: .8px
    }

    .simple {
      --accent: #222;
      --accent-soft: #f2f2f2;
      box-shadow: none;
      border: 1px solid #ddd;
      padding: 48px 66px
    }

    .simple .cv-header {
      display: block;
      text-align: center;
      border-bottom: 2px solid #222;
      padding-bottom: 18px
    }

    .simple .cv-header .profile-photo,
    .simple .cv-header .profile-placeholder {
      width: 78px;
      height: 78px;
      margin: 0 auto 14px
    }

    .simple .cv-name {
      font-size: 30px;
      letter-spacing: 1px;
      text-transform: uppercase
    }

    .simple .cv-job {
      color: #333
    }

    .simple .cv-section h2 {
      border-bottom: 1px solid #888;
      color: #222
    }

    .creative {
      --accent: #6544c7;
      --accent-soft: #f0ecff;
      padding: 0;
      display: grid;
      grid-template-columns: 245px 1fr
    }

    .creative .cv-sidebar {
      background: #29234b;
      color: white;
      margin: 0;
      padding: 42px 25px;
      min-height: 1100px
    }

    .creative .cv-sidebar .cv-name,
    .creative .cv-sidebar .cv-job,
    .creative .cv-sidebar .contact {
      color: white
    }

    .creative .cv-sidebar .cv-section h2 {
      color: #c9baff;
      border-color: #7662bb
    }

    .creative .cv-sidebar .chip {
      background: #453875;
      color: #fff
    }

    .creative .cv-main {
      padding: 48px 42px
    }

    .creative .cv-main .cv-name {
      color: #6544c7
    }

    .creative .cv-main .cv-section h2 {
      color: #6544c7;
      border-color: #d9cffb
    }

    .student {
      --accent: #138a72;
      --accent-soft: #e8f6f2
    }

    .student .cv-header {
      background: #e8f6f2;
      margin: -54px -58px 28px;
      padding: 40px 58px;
      border: 0;
      border-bottom: 5px solid #138a72
    }

    .student .cv-header .profile-photo,
    .student .cv-header .profile-placeholder {
      border: 4px solid white
    }

    .student .cv-columns {
      grid-template-columns: 1fr 1.25fr
    }

    .student .cv-section h2 {
      color: #138a72
    }

    .executive {
      --accent: #b28b45;
      --accent-soft: #f7f2e8;
      font-family: Georgia, serif;
      border-top: 10px double #b28b45
    }

    .executive .cv-header {
      border-bottom: 1px solid #b28b45;
      padding-bottom: 25px
    }

    .executive .cv-name {
      font-family: Georgia, serif;
      letter-spacing: 1.5px;
      font-size: 36px;
      color: #17344e
    }

    .executive .cv-job {
      color: #92713a;
      text-transform: uppercase;
      letter-spacing: 1.3px
    }

    .executive .cv-section h2 {
      color: #92713a;
      border-color: #d8c39a
    }

    .elegant {
      --accent: #9a526c;
      --accent-soft: #f8eef2;
      font-family: Georgia, serif;
      border-bottom: 12px solid #bd8a9c
    }

    .elegant .cv-header {
      justify-content: center;
      text-align: center;
      flex-direction: column;
      border: 0;
      padding-bottom: 26px
    }

    .elegant .cv-header .profile-photo,
    .elegant .cv-header .profile-placeholder {
      width: 88px;
      height: 88px;
      border: 4px solid #f3dce5
    }

    .elegant .cv-name {
      font-weight: 500;
      font-size: 36px;
      color: #9a526c
    }

    .elegant .cv-job {
      font-style: italic;
      color: #9a526c
    }

    .elegant .cv-section h2 {
      color: #9a526c;
      border-color: #d9b7c4;
      font-weight: 500
    }

    .ats-friendly {
      --accent: #222;
      --accent-soft: #f4f4f4;
      box-shadow: none;
      border: 0;
      padding: 38px 50px;
      font-family: Arial, sans-serif
    }

    .ats-friendly .cv-header {
      display: grid;
      grid-template-columns: 66px 1fr;
      grid-template-areas: 'photo name' 'photo job' 'photo contact';
      border-bottom: 1px solid #333;
      padding-bottom: 15px;
      gap: 4px 18px
    }

    .ats-friendly .cv-header .profile-photo,
    .ats-friendly .cv-header .profile-placeholder {
      grid-area: photo
    }

    .ats-friendly .cv-header .cv-name {
      grid-area: name
    }

    .ats-friendly .cv-header .cv-job {
      grid-area: job
    }

    .ats-friendly .cv-header .contact {
      grid-area: contact
    }

    .ats-friendly .profile-photo,
    .ats-friendly .profile-placeholder {
      width: 66px;
      height: 66px
    }

    .ats-friendly .cv-name {
      font-size: 26px
    }

    .ats-friendly .cv-job {
      color: #222
    }

    .ats-friendly .cv-section {
      margin-top: 17px
    }

    .ats-friendly .cv-section h2 {
      font-size: 12px;
      color: #222;
      border-bottom: 1px solid #888;
      letter-spacing: .5px
    }

    .ats-friendly .chip {
      background: none;
      border: 1px solid #bbb;
      color: #222;
      border-radius: 3px
    }

    .notice {
      padding: 12px;
      border-radius: 10px;
      background: #e8f8ef;
      color: #17663a;
      margin: 14px auto;
      max-width: 850px
    }

    @media(max-width:850px) {
      .main {
        margin-left: 0;
        padding: 16px
      }

      .sheet {
        padding: 28px 24px;
        min-height: 0
      }

      .modern {
        grid-template-columns: 200px 1fr;
        padding: 0
      }

      .modern .cv-sidebar {
        margin: 0;
        min-height: 0
      }

      .modern .cv-main {
        padding: 28px 22px
      }

      .cv-sidebar {
        margin: -28px 0 -28px -24px;
        min-height: 0
      }

      .professional .cv-header,
      .student .cv-header {
        margin: -28px -24px 22px;
        padding: 26px 24px
      }

      .creative {
        grid-template-columns: 185px 1fr
      }

      .creative .cv-sidebar {
        padding: 28px 16px
      }

      .creative .cv-main {
        padding: 28px 22px
      }

      .cv-columns {
        gap: 18px
      }
    }

    @media(max-width:600px) {
      .modern {
        display: block
      }

      .modern .cv-sidebar {
        margin: 0;
        min-height: 0
      }

      .modern .cv-main {
        padding: 22px
      }

      .cv-columns {
        grid-template-columns: 1fr
      }

      .cv-sidebar {
        margin: 0;
        padding: 20px;
        min-height: 0
      }

      .creative {
        display: block
      }

      .creative .cv-sidebar {
        margin: 0;
        min-height: 0
      }

      .creative .cv-main {
        padding: 24px
      }

      .cv-header {
        align-items: flex-start
      }

      .cv-name {
        font-size: 27px
      }

      .sheet {
        padding: 24px 18px
      }

      .professional .cv-header,
      .student .cv-header {
        margin: -24px -18px 20px;
        padding: 24px 18px
      }
    }

    @media print {
      @page {
        size: A4;
        margin: 0
      }

      body {
        background: #fff
      }

      .sidebar,
      .top,
      .notice,
      .no-print {
        display: none !important
      }

      .main {
        margin: 0;
        padding: 0
      }

      .sheet {
        max-width: none;
        min-height: 297mm;
        margin: 0;
        box-shadow: none;
        print-color-adjust: exact;
        -webkit-print-color-adjust: exact
      }

      .cv-section,
      .entry {
        break-inside: avoid
      }

      .cv-sidebar {
        min-height: 297mm
      }
    }

    @media screen {
      .sheet {
        font-family: "Be Vietnam Pro", "Noto Sans", "Segoe UI", Arial, sans-serif;
        letter-spacing: normal;
        word-spacing: normal
      }

      .sheet .cv-name,
      .sheet .cv-job,
      .sheet .contact,
      .sheet .cv-section h2,
      .sheet .plain-text,
      .sheet .entry,
      .sheet .chip {
        letter-spacing: normal;
        word-spacing: normal
      }
    }

    @media print {
      .sheet {
        font-family: Inter, Arial, sans-serif
      }

      .sheet.executive,
      .sheet.elegant {
        font-family: Georgia, serif
      }

      .sheet.ats-friendly {
        font-family: Arial, sans-serif
      }

      .sheet .cv-name {
        letter-spacing: -.7px
      }

      .sheet .cv-section h2 {
        letter-spacing: 1.35px
      }

      .sheet.simple .cv-name {
        letter-spacing: 1px
      }

      .sheet.professional .cv-section h2 {
        letter-spacing: .8px
      }

      .sheet.executive .cv-name {
        font-family: Georgia, serif;
        letter-spacing: 1.5px
      }

      .sheet.executive .cv-job {
        letter-spacing: 1.3px
      }

      .sheet.ats-friendly .cv-section h2 {
        letter-spacing: .5px
      }
    }
  </style>
</head>

<body>
  <?php require __DIR__ . '/partials/sidebar.php'; ?>
  <main class="main">
    <header class="top no-print">
      <div>
        <h1><?= ph($cv['title']) ?></h1>
        <p style="color:#687086">Mẫu <?= ph($templateName) ?> · Cập nhật <?= ph($cv['updated_at']) ?></p>
      </div>
      <div class="actions"><a class="btn" href="edit-cv.php?id=<?= $id ?>">✎ Chỉnh sửa</a><a class="btn secondary" href="dashboard.php#my-cvs">CV của tôi</a><button class="btn" onclick="window.print()">Xuất PDF</button></div>
    </header>
    <?php $flash = getFlashMessage();
    if ($flash): ?><div class="notice no-print"><?= ph($flash['message']) ?></div><?php endif; ?>
    <article class="sheet <?= ph($layout) ?>">
      <?php if ($layout === 'modern' || $layout === 'creative'): ?>
        <aside class="cv-sidebar"><?= $photo ?><h1 class="cv-name"><?= ph($name) ?></h1>
          <p class="cv-job"><?= ph($job) ?></p>
          <div class="contact"><?= $contactHtml ?></div><?= $skills ?><?= $languages ?><?= $certificates ?>
        </aside>
        <div class="cv-main"><?= $objective ?><?= $experience ?><?= $projects ?><?= $education ?><?= $activities ?><?= $awards ?></div>
      <?php elseif ($layout === 'professional'): ?>
        <header class="cv-header"><?= $photo ?><div class="cv-header-copy">
            <h1 class="cv-name"><?= ph($name) ?></h1>
            <p class="cv-job"><?= ph($job) ?></p>
            <div class="contact"><?= $contactHtml ?></div>
          </div>
        </header>
        <div class="cv-columns">
          <div><?= $education ?><?= $skills ?><?= $languages ?><?= $certificates ?></div>
          <div><?= $objective ?><?= $experience ?><?= $projects ?><?= $activities ?><?= $awards ?></div>
        </div>
      <?php elseif ($layout === 'simple' || $layout === 'ats-friendly'): ?>
        <header class="cv-header"><?= $photo ?><h1 class="cv-name"><?= ph($name) ?></h1>
          <p class="cv-job"><?= ph($job) ?></p>
          <div class="contact"><?= $contactHtml ?></div>
        </header>
        <?= $objective ?><?= $experience ?><?= $education ?><?= $projects ?><?= $skills ?><?= $languages ?><?= $certificates ?><?= $activities ?><?= $awards ?>
      <?php elseif ($layout === 'student'): ?>
        <header class="cv-header"><?= $photo ?><div class="cv-header-copy">
            <h1 class="cv-name"><?= ph($name) ?></h1>
            <p class="cv-job"><?= ph($job) ?></p>
            <div class="contact"><?= $contactHtml ?></div>
          </div>
        </header>
        <div class="cv-columns">
          <div><?= $education ?><?= $skills ?><?= $languages ?><?= $certificates ?><?= $activities ?></div>
          <div><?= $objective ?><?= $projects ?><?= $experience ?><?= $awards ?></div>
        </div>
      <?php elseif ($layout === 'executive'): ?>
        <header class="cv-header"><?= $photo ?><div class="cv-header-copy">
            <h1 class="cv-name"><?= ph($name) ?></h1>
            <p class="cv-job"><?= ph($job) ?></p>
            <div class="contact"><?= $contactHtml ?></div>
          </div>
        </header>
        <?= $objective ?><?= $experience ?><?= $projects ?><?= $education ?><?= $skills ?><?= $languages ?><?= $certificates ?><?= $awards ?><?= $activities ?>
      <?php else: ?>
        <header class="cv-header"><?= $photo ?><h1 class="cv-name"><?= ph($name) ?></h1>
          <p class="cv-job"><?= ph($job) ?></p>
          <div class="contact"><?= $contactHtml ?></div>
        </header>
        <?= $objective ?><?= $education ?><?= $experience ?><?= $skills ?><?= $projects ?><?= $certificates ?><?= $languages ?><?= $activities ?><?= $awards ?>
      <?php endif; ?>
    </article>
  </main>
</body>

</html>