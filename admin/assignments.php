<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$db    = get_db();
$error = '';

/* ── Handle add assignment POST ── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Phiên làm việc hết hạn.';
    } else {
        $title      = trim($_POST['title']      ?? '');
        $subject    = trim($_POST['subject']    ?? '');
        $student_id = (int)($_POST['student_id'] ?? 0);
        $teacher_id = (int)($_POST['teacher_id'] ?? 0) ?: null;
        $status     = $_POST['status'] ?? 'submitted';
        $grade      = trim($_POST['grade']      ?? '');
        $comment    = trim($_POST['teacher_comment'] ?? '');
        $file_name  = trim($_POST['file_name']  ?? '');

        if (!$title || !$subject || !$student_id) {
            $error = 'Vui lòng điền đầy đủ thông tin bắt buộc.';
        } else {
            $file_path = $file_ext = null;
            if (!empty($_FILES['file']['name'])) {
                $upload = safe_upload($_FILES['file'], UPLOAD_DIR . '/assignments', ALLOWED_EXTS, MAX_UPLOAD_BYTES);
                if (!$upload['ok']) { $error = $upload['msg']; }
                else {
                    $file_path = $upload['path'];
                    $file_name = $upload['file_name'];
                    $file_ext  = $upload['file_ext'];
                }
            } else {
                $file_ext = $file_name ? strtolower(pathinfo($file_name, PATHINFO_EXTENSION)) : null;
            }

            if (!$error) {
                $stmt = $db->prepare(
                    'INSERT INTO assignments (title, subject, file_path, file_name, file_ext, student_id, teacher_id, status, grade, teacher_comment)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([$title, $subject, $file_path, $file_name, $file_ext, $student_id, $teacher_id, $status,
                                $grade ?: null, $comment ?: null]);
                set_flash('success', 'Đã thêm bài tập thành công!');
                redirect('/admin/assignments.php');
            }
        }
    }
}

/* ── Fetch with filters ── */
$where   = ['1=1'];
$params  = [];

$q       = trim($_GET['q']       ?? '');
$subject = trim($_GET['subject'] ?? '');
$status  = trim($_GET['status']  ?? '');

if ($q)       { $where[] = '(a.title LIKE ? OR u.full_name LIKE ?)'; $params[] = "%$q%"; $params[] = "%$q%"; }
if ($subject) { $where[] = 'a.subject = ?'; $params[] = $subject; }
if ($status)  { $where[] = 'a.status  = ?'; $params[] = $status;  }

$sql = 'SELECT a.*, u.full_name, u.student_id AS student_code, u.class,
               t.full_name AS teacher_name, t.subject AS teacher_subject
        FROM assignments a
        JOIN users u ON a.student_id = u.id
        LEFT JOIN users t ON a.teacher_id = t.id
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY a.submitted_at DESC';
$stmt = $db->prepare($sql);
$stmt->execute($params);
$assignments = $stmt->fetchAll();

/* Students and teachers for add form */
$students = $db->query("SELECT id, full_name, student_id FROM users WHERE role='student' ORDER BY full_name")->fetchAll();
$teachers = $db->query("SELECT id, full_name, subject FROM users WHERE role='teacher' ORDER BY subject")->fetchAll();

$page_title = '📋 Quản lý bài tập';
$active_nav = 'assignments';
require __DIR__ . '/includes/header.php';
?>

<div class="admin-page-header">
  <div><div class="admin-page-title">Danh sách bài tập</div><div class="admin-page-sub">Xem, chấm điểm và quản lý tất cả bài tập</div></div>
  <button class="btn-save" id="openAddAssignment">+ Thêm bài tập</button>
</div>

<?php if ($error): ?><div class="flash flash-error"><?= h($error) ?></div><?php endif; ?>

<!-- Filters -->
<form method="get" class="admin-filters" style="margin-bottom:1rem">
  <div class="admin-search-wrap">
    <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
    <input class="admin-input" id="tableSearch" name="q" type="text" placeholder="Tìm tên học sinh, tiêu đề bài…" value="<?= h($q) ?>" />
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
      <thead><tr><th>#</th><th>Học sinh</th><th>Tiêu đề</th><th>Môn học</th><th>Giáo viên</th><th>File</th><th>Trạng thái</th><th>Điểm</th><th>Ngày nộp</th><th>Thao tác</th></tr></thead>
      <tbody>
      <?php if (empty($assignments)): ?>
      <tr><td colspan="9" style="text-align:center;padding:3rem;color:#78716c">📭 Không tìm thấy bài tập nào.</td></tr>
      <?php endif; ?>
      <?php foreach ($assignments as $i => $a): $st = get_status_info($a['status']); ?>
      <tr class="filterable-row" data-status="<?= h($a['status']) ?>" data-subject="<?= h($a['subject']) ?>">
        <td style="color:#78716c;font-size:13px"><?= $i + 1 ?></td>
        <td><div class="student-cell"><div class="student-avatar"><?= h(get_initials($a['full_name'])) ?></div><div class="student-info"><div class="student-name"><?= h($a['full_name']) ?></div><div class="student-id"><?= h($a['student_code'] ?? '') ?> · <?= h($a['class'] ?? '') ?></div></div></div></td>
        <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= h($a['title']) ?></td>
        <td><span class="status-badge" style="background:#ede9fe;color:#7c3aed"><?= h($a['subject']) ?></span></td>
        <td style="font-size:13px;white-space:nowrap"><?= $a['teacher_name'] ? h($a['teacher_name']) : '<span style="color:#78716c">—</span>' ?></td>
        <td style="font-size:13px"><?= h(strtoupper($a['file_ext'] ?? '—')) ?></td>
        <td class="status-cell"><span class="status-badge status-<?= h($a['status']) ?>"><?= $st['icon'] ?> <?= h($st['label']) ?></span></td>
        <td>
          <form method="post" action="/admin/assignment-view.php" style="display:flex;gap:6px;align-items:center">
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
            <a href="/admin/assignment-view.php?id=<?= $a['id'] ?>" class="action-btn view" title="Xem">👁</a>
            <a href="/admin/assignment-view.php?id=<?= $a['id'] ?>" class="action-btn edit" title="Chấm điểm">✎</a>
            <a href="/admin/assignment-delete.php?id=<?= $a['id'] ?>" class="action-btn delete"
               title="Xoá" onclick="return confirm('Xoá bài tập này?')">🗑</a>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Add Assignment Modal -->
<div class="reply-modal" id="addAssignmentModal">
  <div class="reply-box" style="max-width:520px">
    <div class="reply-head"><h2>+ Thêm bài tập</h2><button class="close-btn" id="addAssignmentClose">✕</button></div>
    <div class="reply-body">
      <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add">

        <div style="margin-bottom:.75rem">
          <label class="admin-field-label">Tiêu đề <span style="color:#dc2626">*</span></label>
          <input class="admin-input" type="text" name="title" required />
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem;margin-bottom:.75rem">
          <div>
            <label class="admin-field-label">Môn học <span style="color:#dc2626">*</span></label>
            <select class="admin-input" name="subject" required>
              <option value="">-- Chọn --</option>
              <?php foreach (SUBJECTS as $s): ?><option><?= h($s) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div>
            <label class="admin-field-label">Học sinh <span style="color:#dc2626">*</span></label>
            <select class="admin-input" name="student_id" required>
              <option value="">-- Chọn --</option>
              <?php foreach ($students as $st): ?>
              <option value="<?= $st['id'] ?>"><?= h($st['full_name']) ?> (<?= h($st['student_id'] ?? '') ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div style="margin-bottom:.75rem">
          <label class="admin-field-label">Giáo viên</label>
          <select class="admin-input" name="teacher_id">
            <option value="">-- Chọn giáo viên --</option>
            <?php foreach ($teachers as $t): ?>
            <option value="<?= $t['id'] ?>"><?= h($t['full_name']) ?><?= $t['subject'] ? ' – ' . h($t['subject']) : '' ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem;margin-bottom:.75rem">
          <div>
            <label class="admin-field-label">File đính kèm</label>
            <input class="admin-input" type="file" name="file" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.jpg,.jpeg,.png,.zip" />
          </div>
          <div>
            <label class="admin-field-label">Trạng thái</label>
            <select class="admin-input" name="status">
              <option value="submitted">Đã nộp</option>
              <option value="graded">Đã chấm</option>
              <option value="late">Trễ hạn</option>
              <option value="draft">Nháp</option>
            </select>
          </div>
        </div>
        <div style="margin-bottom:.75rem">
          <label class="admin-field-label">Điểm số</label>
          <input class="admin-input" type="text" name="grade" placeholder="VD: 9/10" />
        </div>
        <div style="margin-bottom:.75rem">
          <label class="admin-field-label">Nhận xét giáo viên</label>
          <textarea class="admin-textarea" name="teacher_comment" rows="2" placeholder="Nhận xét về bài làm…"></textarea>
        </div>
        <button type="submit" class="btn-save" style="width:100%">+ Thêm vào danh sách</button>
      </form>
    </div>
  </div>
</div>

<!-- Delete confirm modal -->
<div class="confirm-overlay" id="confirmOverlay">
  <div class="confirm-box">
    <div class="confirm-icon">🗑️</div>
    <h3>Xác nhận xoá</h3>
    <p>Bạn có chắc muốn xoá <strong id="confirmItemLabel">mục này</strong>? Hành động này không thể hoàn tác.</p>
    <div class="confirm-actions">
      <button class="btn-cancel" id="confirmCancel">Huỷ</button>
      <button class="btn-confirm-delete" id="confirmDelete">🗑 Xoá</button>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
