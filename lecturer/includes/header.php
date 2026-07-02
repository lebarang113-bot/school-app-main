<?php
/* Requires $page_title and $active_nav to be set */
$teacher = current_user();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= h($page_title ?? 'Giáo viên') ?> – <?= h(get_setting('site_name', APP_NAME)) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Nunito:wght@600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">
  <style>
    .admin-sidebar { background: linear-gradient(175deg, #065f46 0%, #047857 60%, #059669 100%); }
    .sidebar-link.active { background: rgba(255,255,255,0.18); }
    .sidebar-link:hover  { background: rgba(255,255,255,0.10); }
    .sidebar-badge { background: #fbbf24; color: #78350f; }
    .btn-save { background: linear-gradient(135deg,#059669,#047857); }
    .btn-save:hover { background: linear-gradient(135deg,#047857,#065f46); }
  </style>
</head>
<body class="admin-body">

<aside class="admin-sidebar" id="adminSidebar">
  <a href="/lecturer/dashboard.php" class="sidebar-logo">
    <div class="sidebar-logo-icon">🎓</div>
    <div class="sidebar-logo-text"><?= h(get_setting('site_name', APP_NAME)) ?><span class="sidebar-logo-sub"><?= h(get_setting('site_tagline', 'Teacher Portal')) ?></span></div>
  </a>
  <div class="sidebar-divider"></div>
  <div class="sidebar-section-label">Giảng dạy</div>
  <nav class="sidebar-nav">
    <a href="/lecturer/dashboard.php"   class="sidebar-link <?= ($active_nav??'')==='dashboard'   ? 'active':'' ?>"><span class="sidebar-link-icon">🏠</span> Dashboard</a>
    <a href="/lecturer/homework.php"    class="sidebar-link <?= ($active_nav??'')==='homework'    ? 'active':'' ?>"><span class="sidebar-link-icon">📚</span> Bài tập đã giao</a>
    <a href="/lecturer/assignments.php" class="sidebar-link <?= ($active_nav??'')==='assignments' ? 'active':'' ?>">
      <span class="sidebar-link-icon">📋</span> Bài tập cần chấm
      <?php
        $stmt_pending = get_db()->prepare("SELECT COUNT(*) FROM assignments WHERE status='submitted' AND teacher_id=?");
        $stmt_pending->execute([$teacher['id']]);
        $pending = $stmt_pending->fetchColumn();
        if ($pending > 0): ?>
      <span class="sidebar-badge"><?= (int)$pending ?></span>
      <?php endif; ?>
    </a>
    <a href="/lecturer/reports.php" class="sidebar-link <?= ($active_nav??'')==='reports' ? 'active':'' ?>">
      <span class="sidebar-link-icon">🐛</span> Báo cáo lỗi
      <?php
        $open = get_db()->query("SELECT COUNT(*) FROM reports WHERE status='open'")->fetchColumn();
        if ($open > 0): ?>
      <span class="sidebar-badge"><?= (int)$open ?></span>
      <?php endif; ?>
    </a>
  </nav>
  <div class="sidebar-divider"></div>
  <div class="sidebar-bottom">
    <a href="/logout.php" class="sidebar-link"><span class="sidebar-link-icon">🚪</span> Đăng xuất</a>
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
        <div class="admin-avatar" style="background:linear-gradient(135deg,#059669,#047857)"><?= h(get_initials($teacher['full_name'])) ?></div>
        <span class="admin-name"><?= h($teacher['full_name']) ?></span>
        <span style="font-size:10px;padding:2px 7px;border-radius:20px;background:#059669;color:white;font-weight:700;margin-left:4px">GV</span>
      </div>
    </div>
  </header>

  <div class="admin-content">
  <?= flash_html() ?>
