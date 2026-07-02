<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_teacher();

$db      = get_db();
$teacher = current_user();
$error   = '';

/* ── Create homework POST ── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create_homework') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Phiên làm việc hết hạn.';
    } else {
        $title       = trim($_POST['title']       ?? '');
        $subject     = trim($_POST['subject']     ?? '');
        $description = trim($_POST['description'] ?? '');
        $due_date    = trim($_POST['due_date']    ?? '') ?: null;

        if (!$title || !$subject) {
            $error = 'Vui lòng nhập tiêu đề và chọn môn học.';
        } else {
            $file_path = $file_name = $file_size = $file_ext = null;

            if (!empty($_FILES['file']['name'])) {
                $upload = safe_upload(
                    $_FILES['file'],
                    UPLOAD_DIR . '/homework',
                    ALLOWED_EXTS,
                    MAX_UPLOAD_BYTES
                );
                if (!$upload['ok']) {
                    $error = $upload['msg'];
                } else {
                    $file_path = $upload['path'];
                    $file_name = $upload['file_name'];
                    $file_size = $upload['file_size'];
                    $file_ext  = $upload['file_ext'];
                }
            }

            if (!$error) {
                $db->prepare(
                    'INSERT INTO homework (teacher_id, title, subject, description, file_path, file_name, file_size, file_ext, due_date)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                )->execute([$teacher['id'], $title, $subject, $description, $file_path, $file_name, $file_size, $file_ext, $due_date]);
                set_flash('success', 'Đã đăng bài tập mới!');
                redirect('/lecturer/homework.php');
            }
        }
    }
}

/* ── Delete homework POST ── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_homework') {
    if (verify_csrf($_POST['csrf_token'] ?? '')) {
        $hid = (int)($_POST['homework_id'] ?? 0);
        if ($hid) {
            $hw = $db->prepare('SELECT * FROM homework WHERE id = ? AND teacher_id = ?');
            $hw->execute([$hid, $teacher['id']]);
            $hw = $hw->fetch();
            if ($hw) {
                if ($hw['file_path'] && file_exists($hw['file_path'])) {
                    unlink($hw['file_path']);
                }
                $db->prepare('DELETE FROM homework WHERE id = ? AND teacher_id = ?')->execute([$hid, $teacher['id']]);
                set_flash('success', 'Đã xoá bài tập.');
            }
        }
    }
    redirect('/lecturer/homework.php');
}

/* ── Fetch homework list ── */
$stmt = $db->prepare(
    'SELECT h.*,
            (SELECT COUNT(*) FROM assignments a WHERE a.homework_id = h.id) AS submission_count
     FROM homework h WHERE h.teacher_id = ? ORDER BY h.created_at DESC'
);
$stmt->execute([$teacher['id']]);
$homeworks = $stmt->fetchAll();

$page_title = '📚 Bài tập đã giao';
$active_nav = 'homework';
require __DIR__ . '/includes/header.php';
?>

<div class="admin-page-header">
  <div>
    <div class="admin-page-title">Bài tập đã giao</div>
    <div class="admin-page-sub">Tạo và quản lý bài tập cho học sinh</div>
  </div>
  <button class="btn-save" id="openCreateHw">+ Tạo bài tập mới</button>
</div>

<?php if ($error): ?><div class="flash flash-error"><?= h($error) ?></div><?php endif; ?>

<div class="admin-card">
  <div class="admin-table-wrap">
    <table class="admin-table">
      <thead>
        <tr><th>#</th><th>Tiêu đề</th><th>Môn học</th><th>Hạn nộp</th><th>File đính kèm</th><th>Bài đã nộp</th><th>Ngày tạo</th><th>Thao tác</th></tr>
      </thead>
      <tbody>
      <?php if (empty($homeworks)): ?>
      <tr><td colspan="8" style="text-align:center;padding:3rem;color:#78716c">📭 Chưa có bài tập nào. Hãy tạo bài tập đầu tiên!</td></tr>
      <?php endif; ?>
      <?php foreach ($homeworks as $i => $hw): ?>
      <tr>
        <td style="color:#78716c;font-size:13px"><?= $i + 1 ?></td>
        <td>
          <div class="student-name"><?= h($hw['title']) ?></div>
          <?php if ($hw['description']): ?>
          <div class="student-id" style="margin-top:2px"><?= h(mb_substr($hw['description'], 0, 60)) ?><?= mb_strlen($hw['description']) > 60 ? '…' : '' ?></div>
          <?php endif; ?>
        </td>
        <td><span class="status-badge" style="background:#d1fae5;color:#065f46"><?= h($hw['subject']) ?></span></td>
        <td style="font-size:13px;color:<?= $hw['due_date'] && $hw['due_date'] < date('Y-m-d') ? '#dc2626' : '#78716c' ?>;white-space:nowrap">
          <?= $hw['due_date'] ? date('d/m/Y', strtotime($hw['due_date'])) : '—' ?>
          <?php if ($hw['due_date'] && $hw['due_date'] < date('Y-m-d')): ?>
          <span style="font-size:11px;background:#fee2e2;color:#dc2626;padding:1px 6px;border-radius:20px;margin-left:4px">Đã hết hạn</span>
          <?php endif; ?>
        </td>
        <td>
          <?php if ($hw['file_name']): ?>
          <a href="/download.php?type=homework&id=<?= $hw['id'] ?>" class="action-btn view" title="Tải xuống" style="text-decoration:none">
            📎 <?= h(strtoupper($hw['file_ext'] ?? '')) ?>
          </a>
          <?php else: ?>
          <span style="color:#78716c;font-size:13px">—</span>
          <?php endif; ?>
        </td>
        <td>
          <span class="status-badge" style="background:#ede9fe;color:#7c3aed">
            <?= (int)$hw['submission_count'] ?> bài
          </span>
        </td>
        <td style="font-size:13px;color:#78716c;white-space:nowrap"><?= date('d/m/Y', strtotime($hw['created_at'])) ?></td>
        <td>
          <form method="post" style="display:inline"
                onsubmit="return confirm('Xoá bài tập này? Các bài nộp vẫn được giữ lại.')">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete_homework">
            <input type="hidden" name="homework_id" value="<?= $hw['id'] ?>">
            <button type="submit" class="action-btn delete" title="Xoá">🗑</button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Create Homework Modal -->
<div class="reply-modal" id="createHwModal">
  <div class="reply-box" style="max-width:520px">
    <div class="reply-head"><h2>📚 Tạo bài tập mới</h2><button class="close-btn" id="createHwClose">✕</button></div>
    <div class="reply-body">
      <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create_homework">
        <div style="margin-bottom:.75rem">
          <label class="admin-field-label">Tiêu đề <span style="color:#dc2626">*</span></label>
          <input class="admin-input" type="text" name="title" placeholder="VD: Chương 3 – Phương trình vi phân" required style="padding-left:12px" />
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem;margin-bottom:.75rem">
          <div>
            <label class="admin-field-label">Môn học <span style="color:#dc2626">*</span></label>
            <select class="admin-input" name="subject" required style="padding-left:12px">
              <option value="">-- Chọn môn --</option>
              <?php foreach (SUBJECTS as $s): ?>
              <option><?= h($s) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label class="admin-field-label">Hạn nộp</label>
            <input class="admin-input" type="date" name="due_date" min="<?= date('Y-m-d') ?>" style="padding-left:12px" />
          </div>
        </div>
        <div style="margin-bottom:.75rem">
          <label class="admin-field-label">Mô tả / yêu cầu</label>
          <textarea class="admin-input" name="description" rows="3" placeholder="Nêu yêu cầu bài tập…" style="padding:8px 12px;resize:vertical"></textarea>
        </div>
        <div style="margin-bottom:1rem">
          <label class="admin-field-label">File đính kèm (tuỳ chọn)</label>
          <input class="admin-input" type="file" name="file" style="padding:6px 12px"
                 accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.jpg,.jpeg,.png,.zip,.rar,.txt" />
          <div style="font-size:11px;color:#78716c;margin-top:4px">PDF, DOCX, PPTX, XLSX, ZIP… tối đa 50 MB</div>
        </div>
        <button type="submit" class="btn-save" style="width:100%">📤 Đăng bài tập</button>
      </form>
    </div>
  </div>
</div>

<script>
(function () {
  const btn   = document.getElementById('openCreateHw');
  const modal = document.getElementById('createHwModal');
  const close = document.getElementById('createHwClose');
  btn.addEventListener('click',  () => modal.classList.add('open'));
  close.addEventListener('click', () => modal.classList.remove('open'));
  modal.addEventListener('click', e => { if (e.target === modal) modal.classList.remove('open'); });
})();
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
