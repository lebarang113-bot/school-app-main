<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$db = get_db();

/* Stats */
$cnt_open        = $db->query("SELECT COUNT(*) FROM reports WHERE status='open'")->fetchColumn();
$cnt_in_progress = $db->query("SELECT COUNT(*) FROM reports WHERE status='in_progress'")->fetchColumn();
$cnt_resolved    = $db->query("SELECT COUNT(*) FROM reports WHERE status='resolved'")->fetchColumn();

/* Filters */
$q      = trim($_GET['q']      ?? '');
$status = trim($_GET['status'] ?? '');

$where  = ['1=1'];
$params = [];

if ($q) {
    $where[]  = '(r.subject LIKE ? OR r.name LIKE ? OR u.full_name LIKE ?)';
    $params[] = "%$q%"; $params[] = "%$q%"; $params[] = "%$q%";
}
if ($status) { $where[] = 'r.status = ?'; $params[] = $status; }

$sql = 'SELECT r.*, u.full_name, u.student_id AS student_code
        FROM reports r LEFT JOIN users u ON r.student_id = u.id
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY r.created_at DESC';
$stmt = $db->prepare($sql);
$stmt->execute($params);
$reports = $stmt->fetchAll();

$STATUS_MAP = [
    'open'        => ['cls' => 'status-open',        'lbl' => '🔴 Mới'],
    'in_progress' => ['cls' => 'status-in_progress', 'lbl' => '⟳ Đang xử lý'],
    'resolved'    => ['cls' => 'status-resolved',    'lbl' => '✓ Giải quyết'],
];

$page_title = '🐛 Báo cáo lỗi';
$active_nav = 'reports';
require __DIR__ . '/includes/header.php';
?>

<div class="admin-page-header">
  <div>
    <div class="admin-page-title">Báo cáo lỗi &amp; Góp ý</div>
    <div class="admin-page-sub">Xem và phản hồi báo cáo từ học sinh</div>
  </div>
</div>

<!-- Stats -->
<div class="admin-stats" style="grid-template-columns:repeat(3,1fr);margin-bottom:1.5rem">
  <div class="admin-stat-card">
    <div class="admin-stat-header">
      <span class="admin-stat-label">Mới / Chờ xử lý</span>
      <div class="admin-stat-icon" style="background:#fee2e2">🔴</div>
    </div>
    <div class="admin-stat-value" style="color:#dc2626"><?= number_format($cnt_open) ?></div>
    <div class="admin-stat-trend" style="color:#dc2626">Cần phản hồi sớm</div>
  </div>
  <div class="admin-stat-card">
    <div class="admin-stat-header">
      <span class="admin-stat-label">Đang xử lý</span>
      <div class="admin-stat-icon" style="background:#fef9c3">🟡</div>
    </div>
    <div class="admin-stat-value" style="color:#d97706"><?= number_format($cnt_in_progress) ?></div>
    <div class="admin-stat-trend">Trong tiến trình</div>
  </div>
  <div class="admin-stat-card">
    <div class="admin-stat-header">
      <span class="admin-stat-label">Đã giải quyết</span>
      <div class="admin-stat-icon" style="background:#dcfce7">✅</div>
    </div>
    <div class="admin-stat-value" style="color:#16a34a"><?= number_format($cnt_resolved) ?></div>
    <div class="admin-stat-trend">Tổng cộng</div>
  </div>
</div>

<!-- Filters -->
<form method="get" class="admin-filters" style="margin-bottom:1rem">
  <div class="admin-search-wrap">
    <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
    <input class="admin-input" id="tableSearch" name="q" type="text"
           placeholder="Tìm theo tên, tiêu đề vấn đề…" value="<?= h($q) ?>" />
  </div>
  <div class="admin-select-wrap">
    <select class="admin-input" name="status" onchange="this.form.submit()">
      <option value="">Tất cả trạng thái</option>
      <option value="open"        <?= $status==='open'        ? 'selected':'' ?>>Mới</option>
      <option value="in_progress" <?= $status==='in_progress' ? 'selected':'' ?>>Đang xử lý</option>
      <option value="resolved"    <?= $status==='resolved'    ? 'selected':'' ?>>Đã giải quyết</option>
    </select>
  </div>
</form>

<div class="admin-card">
  <div class="admin-table-wrap">
    <table class="admin-table">
      <thead>
        <tr>
          <th>#</th><th>Học sinh</th><th>Tiêu đề vấn đề</th>
          <th>File đính kèm</th><th>Trạng thái</th><th>Ngày gửi</th><th>Thao tác</th>
        </tr>
      </thead>
      <tbody>
      <?php if (empty($reports)): ?>
      <tr><td colspan="7" style="text-align:center;padding:3rem;color:#78716c">📭 Không có báo cáo nào phù hợp.</td></tr>
      <?php endif; ?>
      <?php foreach ($reports as $i => $r):
        $sm   = $STATUS_MAP[$r['status']] ?? ['cls' => '', 'lbl' => h($r['status'])];
        $name = $r['full_name'] ?? $r['name'];
        $code = $r['student_code'] ?? '';
      ?>
      <tr class="filterable-row" data-status="<?= h($r['status']) ?>">
        <td style="color:#78716c;font-size:13px"><?= $i + 1 ?></td>
        <td>
          <div class="student-cell">
            <div class="student-avatar"><?= h(get_initials($name)) ?></div>
            <div class="student-info">
              <div class="student-name"><?= h($name) ?></div>
              <?php if ($code): ?><div class="student-id"><?= h($code) ?></div><?php endif; ?>
            </div>
          </div>
        </td>
        <td style="max-width:220px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= h($r['subject']) ?></td>
        <td style="font-size:13px;color:#78716c"><?= $r['file_name'] ? h($r['file_name']) : '—' ?></td>
        <td><span class="status-badge <?= $sm['cls'] ?>"><?= $sm['lbl'] ?></span></td>
        <td style="font-size:13px;color:#78716c;white-space:nowrap"><?= date('d/m/Y', strtotime($r['created_at'])) ?></td>
        <td>
          <div class="table-actions">
            <a href="/admin/report-view.php?id=<?= $r['id'] ?>" class="action-btn view" title="Xem chi tiết">👁</a>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
