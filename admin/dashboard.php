<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$db = get_db();

$total_students    = $db->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn();
$total_assignments = $db->query("SELECT COUNT(*) FROM assignments")->fetchColumn();
$pending_grade     = $db->query("SELECT COUNT(*) FROM assignments WHERE status='submitted'")->fetchColumn();
$open_reports      = $db->query("SELECT COUNT(*) FROM reports WHERE status='open'")->fetchColumn();

$recent_assignments = $db->query(
    "SELECT a.*, u.full_name, u.student_id AS student_code
     FROM assignments a JOIN users u ON a.student_id = u.id
     ORDER BY a.submitted_at DESC LIMIT 5"
)->fetchAll();

$recent_reports = $db->query(
    "SELECT r.*, u.full_name
     FROM reports r LEFT JOIN users u ON r.student_id = u.id
     ORDER BY r.created_at DESC LIMIT 5"
)->fetchAll();

$page_title = '🏠 Dashboard';
$active_nav = 'dashboard';
require __DIR__ . '/includes/header.php';
?>

<div class="admin-page-header">
  <div><div class="admin-page-title">Dashboard</div><div class="admin-page-sub">Tổng quan hệ thống AssignmentHub</div></div>
</div>

<div class="admin-stats">
  <div class="admin-stat-card">
    <div class="admin-stat-header"><span class="admin-stat-label">Học sinh</span><div class="admin-stat-icon" style="background:#ede9fe">👨‍🎓</div></div>
    <div class="admin-stat-value"><?= number_format($total_students) ?></div>
    <div class="admin-stat-trend">Đã đăng ký</div>
  </div>
  <div class="admin-stat-card">
    <div class="admin-stat-header"><span class="admin-stat-label">Bài nộp</span><div class="admin-stat-icon" style="background:#dbeafe">📚</div></div>
    <div class="admin-stat-value"><?= number_format($total_assignments) ?></div>
    <div class="admin-stat-trend">Tổng cộng</div>
  </div>
  <div class="admin-stat-card">
    <div class="admin-stat-header"><span class="admin-stat-label">Chờ chấm</span><div class="admin-stat-icon" style="background:#fef9c3">⏳</div></div>
    <div class="admin-stat-value" style="color:#d97706"><?= number_format($pending_grade) ?></div>
    <div class="admin-stat-trend">Cần xử lý</div>
  </div>
  <div class="admin-stat-card">
    <div class="admin-stat-header"><span class="admin-stat-label">Báo cáo mới</span><div class="admin-stat-icon" style="background:#fee2e2">🐛</div></div>
    <div class="admin-stat-value" style="color:#dc2626"><?= number_format($open_reports) ?></div>
    <div class="admin-stat-trend">Chưa xử lý</div>
  </div>
</div>

<div class="admin-card" style="margin-top:1.5rem">
  <div class="admin-card-head">
    <span>Bài tập gần đây</span>
    <a href="/admin/assignments.php" style="font-size:13px;color:#4f46e5;text-decoration:none">Xem tất cả →</a>
  </div>
  <div class="admin-table-wrap">
    <table class="admin-table">
      <thead><tr><th>Học sinh</th><th>Tiêu đề</th><th>Môn</th><th>Trạng thái</th><th>Điểm</th><th>Ngày nộp</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($recent_assignments as $a): $st = get_status_info($a['status']); ?>
      <tr>
        <td><div class="student-cell"><div class="student-avatar"><?= h(get_initials($a['full_name'])) ?></div><div class="student-info"><div class="student-name"><?= h($a['full_name']) ?></div><div class="student-id"><?= h($a['student_code'] ?? '') ?></div></div></div></td>
        <td style="max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= h($a['title']) ?></td>
        <td><span class="status-badge" style="background:#ede9fe;color:#7c3aed"><?= h($a['subject']) ?></span></td>
        <td><span class="status-badge status-<?= h($a['status']) ?>"><?= $st['icon'] ?> <?= h($st['label']) ?></span></td>
        <td><?= h($a['grade'] ?? '—') ?></td>
        <td style="font-size:13px;color:#78716c;white-space:nowrap"><?= date('d/m/Y', strtotime($a['submitted_at'])) ?></td>
        <td><a href="/admin/assignment-view.php?id=<?= $a['id'] ?>" class="action-btn view">👁</a></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="admin-card" style="margin-top:1.5rem">
  <div class="admin-card-head">
    <span>Báo cáo lỗi gần đây</span>
    <a href="/admin/reports.php" style="font-size:13px;color:#4f46e5;text-decoration:none">Xem tất cả →</a>
  </div>
  <div class="admin-table-wrap">
    <table class="admin-table">
      <thead><tr><th>Học sinh</th><th>Tiêu đề</th><th>Trạng thái</th><th>Ngày gửi</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($recent_reports as $r):
        $rs_map = ['open'=>'status-open','in_progress'=>'status-in_progress','resolved'=>'status-resolved'];
        $rs_lbl = ['open'=>'🔴 Mới','in_progress'=>'⟳ Đang xử lý','resolved'=>'✓ Giải quyết'];
      ?>
      <tr>
        <td><strong><?= h($r['full_name'] ?? $r['name']) ?></strong></td>
        <td><?= h($r['subject']) ?></td>
        <td><span class="status-badge <?= $rs_map[$r['status']] ?? '' ?>"><?= $rs_lbl[$r['status']] ?? h($r['status']) ?></span></td>
        <td style="font-size:13px;color:#78716c;white-space:nowrap"><?= date('d/m/Y', strtotime($r['created_at'])) ?></td>
        <td><a href="/admin/report-view.php?id=<?= $r['id'] ?>" class="action-btn view">👁</a></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
