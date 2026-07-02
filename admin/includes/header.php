<?php
/* Requires $page_title and $active_nav to be set */
$admin = current_user();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= h($page_title ?? 'Admin') ?> – <?= h(get_setting('site_name', APP_NAME)) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Nunito:wght@600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">
</head>
<body class="admin-body">

<aside class="admin-sidebar" id="adminSidebar">
  <a href="/admin/dashboard.php" class="sidebar-logo">
    <div class="sidebar-logo-icon">🎓</div>
    <div class="sidebar-logo-text"><?= h(get_setting('site_name', APP_NAME)) ?><span class="sidebar-logo-sub">Admin Panel</span></div>
  </a>
  <div class="sidebar-divider"></div>
  <div class="sidebar-section-label">Quản lý</div>
  <nav class="sidebar-nav">
    <a href="/admin/dashboard.php"   class="sidebar-link <?= ($active_nav??'')==='dashboard'   ? 'active':'' ?>"><span class="sidebar-link-icon">🏠</span> Dashboard</a>
    <a href="/admin/assignments.php" class="sidebar-link <?= ($active_nav??'')==='assignments' ? 'active':'' ?>"><span class="sidebar-link-icon">📋</span> Bài tập</a>
    <a href="/admin/users.php"       class="sidebar-link <?= ($active_nav??'')==='users'       ? 'active':'' ?>"><span class="sidebar-link-icon">👥</span> Người dùng</a>
    <a href="/admin/reports.php"     class="sidebar-link <?= ($active_nav??'')==='reports'     ? 'active':'' ?>">
      <span class="sidebar-link-icon">🐛</span> Báo cáo lỗi
      <?php
        $open_count = get_db()->query("SELECT COUNT(*) FROM reports WHERE status='open'")->fetchColumn();
        if ($open_count > 0): ?>
      <span class="sidebar-badge"><?= (int)$open_count ?></span>
      <?php endif; ?>
    </a>
    <a href="/admin/settings.php" class="sidebar-link <?= ($active_nav??'')==='settings' ? 'active':'' ?>"><span class="sidebar-link-icon">⚙</span> Cài đặt</a>
  </nav>
  <div class="sidebar-divider"></div>
  <div class="sidebar-bottom">
    <a href="/admin/logout.php" class="sidebar-link"><span class="sidebar-link-icon">🚪</span> Đăng xuất</a>
  </div>
</aside>

<div class="admin-main">
  <header class="admin-topbar">
    <div style="display:flex;align-items:center;gap:10px">
      <button class="sidebar-toggle" id="sidebarToggle">☰</button>
      <span class="topbar-title"><?= h($page_title ?? '') ?></span>
    </div>
    <div class="topbar-right">
      <div class="admin-avatar-pill">
        <div class="admin-avatar"><?= h(get_initials($admin['full_name'])) ?></div>
        <span class="admin-name"><?= h($admin['full_name']) ?></span>
        <span style="font-size:10px;padding:2px 7px;border-radius:20px;background:#4f46e5;color:white;font-weight:700;margin-left:4px">Admin</span>
      </div>
    </div>
  </header>

  <div class="admin-content">
  <?= flash_html() ?>
