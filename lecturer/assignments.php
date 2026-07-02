<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_teacher();

$db      = get_db();
$teacher = current_user();

$where  = ['a.teacher_id = ?'];
$params = [$teacher['id']];

$q       = trim($_GET['q']       ?? '');
$subject = trim($_GET['subject'] ?? '');
$status  = trim($_GET['status']  ?? '');

if ($q)       { $where[] = '(a.title LIKE ? OR u.full_name LIKE ?)'; $params[] = "%$q%"; $params[] = "%$q%"; }
if ($subject) { $where[] = 'a.subject = ?'; $params[] = $subject; }
if ($status)  { $where[] = 'a.status  = ?'; $params[] = $status; }

$sql = 'SELECT a.*, u.full_name, u.student_id AS student_code, u.class
        FROM assignments a JOIN users u ON a.student_id = u.id
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY a.submitted_at DESC';
$stmt = $db->prepare($sql);
$stmt->execute($params);
$assignments = $stmt->fetchAll();

$page_title = '📋 Bài tập cần chấm';
$active_nav = 'assignments';
require __DIR__ . '/includes/header.php';
?>

<div class="admin-page-header">
  <div>
    <div class="admin-page-title">Danh sách bài tập</div>
    <div class="admin-page-sub">Xem và chấm điểm tất cả bài nộp</div>
  </div>
</div>

<form method="get" class="admin-filters" style="margin-bottom:1rem">
  <div class="admin-search-wrap">
    <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
    <input class="admin-input" name="q" type="text" placeholder="Tìm tên học sinh, tiêu đề bài…" value="<?= h($q) ?>" />
  </div>
  <div class="admin-select-wrap">
    <select class="admin-input" name="subject" onchange="this.form.submit()">
      <option value="">Tất cả môn</option>
      <?php foreach (SUBJECTS as $s): ?>
      <option <?= $subject === $s ? 'selected' : '' ?>><?= h($s) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="admin-select-wrap">
    <select class="admin-input" name="status" onchange="this.form.submit()">
      <option value="">Tất cả trạng thái</option>
      <option value="submitted" <?= $status==='submitted'?'selected':'' ?>>Đã nộp</option>
      <option value="graded"    <?= $status==='graded'   ?'selected':'' ?>>Đã chấm</option>
      <option value="late"      <?= $status==='late'     ?'selected':'' ?>>Trễ hạn</option>
      <option value="draft"     <?= $status==='draft'    ?'selected':'' ?>>Nháp</option>
    </select>
  </div>
</form>

<div class="admin-card">
  <div class="admin-table-wrap">
    <table class="admin-table">
      <thead><tr><th>#</th><th>Học sinh</th><th>Tiêu đề</th><th>Môn học</th><th>File</th><th>Trạng thái</th><th>Điểm</th><th>Ngày nộp</th><th>Thao tác</th></tr></thead>
      <tbody>
      <?php if (empty($assignments)): ?>
      <tr><td colspan="9" style="text-align:center;padding:3rem;color:#78716c">📭 Không tìm thấy bài tập nào.</td></tr>
      <?php endif; ?>
      <?php foreach ($assignments as $i => $a): $st = get_status_info($a['status']); ?>
      <tr>
        <td style="color:#78716c;font-size:13px"><?= $i + 1 ?></td>
        <td><div class="student-cell"><div class="student-avatar"><?= h(get_initials($a['full_name'])) ?></div><div class="student-info"><div class="student-name"><?= h($a['full_name']) ?></div><div class="student-id"><?= h($a['student_code'] ?? '') ?> · <?= h($a['class'] ?? '') ?></div></div></div></td>
        <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= h($a['title']) ?></td>
        <td><span class="status-badge" style="background:#d1fae5;color:#065f46"><?= h($a['subject']) ?></span></td>
        <td style="font-size:13px"><?= h(strtoupper($a['file_ext'] ?? '—')) ?></td>
        <td><span class="status-badge status-<?= h($a['status']) ?>"><?= $st['icon'] ?> <?= h($st['label']) ?></span></td>
        <td>
          <form method="post" action="/lecturer/grade.php" style="display:flex;gap:6px;align-items:center">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="grade">
            <input type="hidden" name="id" value="<?= $a['id'] ?>">
            <input class="grade-input" type="text" name="grade" value="<?= h($a['grade'] ?? '') ?>" placeholder="—" />
            <button type="submit" class="grade-save-btn">Lưu</button>
          </form>
        </td>
        <td style="color:#78716c;font-size:13px;white-space:nowrap"><?= date('d/m/Y', strtotime($a['submitted_at'])) ?></td>
        <td>
          <div class="table-actions">
            <a href="/lecturer/grade.php?id=<?= $a['id'] ?>" class="action-btn view" title="Xem">👁</a>
            <a href="/lecturer/grade.php?id=<?= $a['id'] ?>" class="action-btn edit" title="Chấm điểm">✎</a>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
