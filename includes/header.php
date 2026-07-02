<?php
$user     = current_user();
$initials = get_initials($user['full_name'] ?? '');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= h($page_title ?? get_setting('site_name', APP_NAME)) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Nunito:wght@600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>

<nav>
  <div class="nav-inner">
    <a href="/student/assignments.php" class="logo">
      <div class="logo-icon">🎓</div>
      <div class="logo-text"><?= h(get_setting('site_name', APP_NAME)) ?></div>
    </a>
    <div class="nav-links" style="display:flex;gap:4px">
      <a href="/student/homework.php"    style="padding:6px 14px;border-radius:8px;font-size:13px;font-weight:600;text-decoration:none;color:var(--muted-fg);font-family:'Inter',sans-serif">📚 Bài tập</a>
      <a href="/student/assignments.php" style="padding:6px 14px;border-radius:8px;font-size:13px;font-weight:600;text-decoration:none;color:var(--muted-fg);font-family:'Inter',sans-serif">📋 Bài nộp</a>
    </div>
    <div class="nav-right">
      <button class="notification-btn" type="button" title="Thông báo">
        🔔<span class="notifification-dot"></span>
      </button>
      <div class="avatar-pill" id="avatarPill">
        <div class="avatar"><?= h($initials) ?></div>
        <div class="avatar-name"><?= h($user['full_name'] ?? '') ?></div>
        <span style="font-size:11px;color:var(--muted-fg);margin-left:2px">▾</span>
        <div class="dropdown-menu" id="avatarDropdown">
          <a href="#" class="dropdown-item">👤 Hồ sơ của tôi</a>
          <a href="/student/report.php" class="dropdown-item">🐛 Báo cáo lỗi</a>
          <div class="dropdown-divider"></div>
          <a href="/logout.php" class="dropdown-item danger">🚪 Đăng xuất</a>
        </div>
      </div>
    </div>
  </div>
</nav>

<main>
<?= flash_html() ?>
