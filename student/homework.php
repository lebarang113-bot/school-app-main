<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_student();

$db   = get_db();
$user = current_user();
$error = '';

/* ── Submit homework POST ── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'submit_homework') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Phiên làm việc hết hạn.';
    } else {
        $homework_id = (int)($_POST['homework_id'] ?? 0);
        $title       = trim($_POST['title']        ?? '');
        $description = trim($_POST['description']  ?? '');

        $hw = null;
        if ($homework_id) {
            $s = $db->prepare('SELECT * FROM homework WHERE id = ?');
            $s->execute([$homework_id]);
            $hw = $s->fetch();
        }

        if (!$hw) {
            $error = 'Bài tập không tồn tại.';
        } elseif (!$title) {
            $error = 'Vui lòng nhập tiêu đề bài nộp.';
        } elseif (empty($_FILES['file']['name'])) {
            $error = 'Vui lòng chọn file bài làm.';
        } else {
            $already = $db->prepare('SELECT id FROM assignments WHERE student_id = ? AND homework_id = ? LIMIT 1');
            $already->execute([$user['id'], $homework_id]);
            if ($already->fetch()) {
                $error = 'Bạn đã nộp bài tập này rồi.';
            } else {
                $upload = safe_upload(
                    $_FILES['file'],
                    UPLOAD_DIR . '/assignments',
                    ALLOWED_EXTS,
                    MAX_UPLOAD_BYTES
                );
                if (!$upload['ok']) {
                    $error = $upload['msg'];
                } else {
                    $db->prepare(
                        'INSERT INTO assignments
                         (homework_id, title, subject, description, file_path, file_name, file_size, file_ext, student_id, teacher_id, status)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "submitted")'
                    )->execute([
                        $homework_id,
                        $title,
                        $hw['subject'],
                        $description,
                        $upload['path'],
                        $upload['file_name'],
                        $upload['file_size'],
                        $upload['file_ext'],
                        $user['id'],
                        $hw['teacher_id'],
                    ]);
                    set_flash('success', 'Nộp bài thành công!');
                    redirect('/student/homework.php');
                }
            }
        }
    }
}

/* ── Fetch homework list ── */
$stmt = $db->prepare(
    'SELECT h.*, u.full_name AS teacher_name,
            (SELECT id FROM assignments WHERE student_id = ? AND homework_id = h.id LIMIT 1) AS my_submission_id
     FROM homework h
     JOIN users u ON h.teacher_id = u.id
     ORDER BY h.due_date ASC, h.created_at DESC'
);
$stmt->execute([$user['id']]);
$homeworks = $stmt->fetchAll();

$page_title   = 'Bài tập cần làm – ' . APP_NAME;
$active_page  = 'homework';
require ROOT_DIR . '/includes/header.php';
?>

<?php if ($error): ?>
<div class="flash flash-error"><?= h($error) ?></div>
<?php endif; ?>

<section class="page-header">
  <div>
    <h1>Bài tập cần làm</h1>
    <p>Danh sách bài tập giáo viên giao — tải đề và nộp bài của bạn</p>
  </div>
</section>

<?php if (empty($homeworks)): ?>
<div class="empty">
  <div class="empty-icon">📚</div>
  <h3>Chưa có bài tập nào</h3>
  <p>Giáo viên chưa giao bài tập. Hãy quay lại sau!</p>
</div>
<?php else: ?>

<div class="submissions" style="display:grid;gap:1rem">
  <?php foreach ($homeworks as $hw):
    $overdue  = $hw['due_date'] && $hw['due_date'] < date('Y-m-d');
    $submitted = !empty($hw['my_submission_id']);
  ?>
  <div class="submission-card" style="border-left:4px solid <?= $submitted ? '#059669' : ($overdue ? '#dc2626' : '#4f46e5') ?>">
    <div class="sub-top">
      <div class="sub-meta">
        <span class="subject-tag"><?= h($hw['subject']) ?></span>
        <?php if ($submitted): ?>
        <span class="status-badge status-graded">✓ Đã nộp</span>
        <?php elseif ($overdue): ?>
        <span class="status-badge status-late">⚠ Đã hết hạn</span>
        <?php else: ?>
        <span class="status-badge status-submitted">○ Chưa nộp</span>
        <?php endif; ?>
      </div>
      <div class="sub-date">
        🧑‍🏫 <?= h($hw['teacher_name']) ?>
        <?php if ($hw['due_date']): ?>
        &nbsp;·&nbsp; 🗓 Hạn nộp: <strong style="color:<?= $overdue ? '#dc2626' : 'inherit' ?>"><?= date('d/m/Y', strtotime($hw['due_date'])) ?></strong>
        <?php endif; ?>
      </div>
    </div>
    <div class="sub-title"><?= h($hw['title']) ?></div>
    <?php if ($hw['description']): ?>
    <div class="sub-desc" style="margin-top:.4rem;font-size:13px;color:var(--muted-fg)"><?= nl2br(h($hw['description'])) ?></div>
    <?php endif; ?>
    <div class="sub-footer" style="margin-top:.75rem;display:flex;gap:.5rem;flex-wrap:wrap">
      <?php if ($hw['file_name']): ?>
      <a href="/download.php?type=homework&id=<?= $hw['id'] ?>"
         class="btn-upload" style="font-size:13px;padding:6px 14px;background:linear-gradient(135deg,#4f46e5,#7c3aed);text-decoration:none">
        📎 Tải đề bài (<?= h(strtoupper($hw['file_ext'] ?? '')) ?>)
      </a>
      <?php endif; ?>
      <?php if (!$submitted): ?>
      <button class="btn-upload" style="font-size:13px;padding:6px 14px"
              onclick="openSubmit(<?= $hw['id'] ?>, '<?= h(addslashes($hw['title'])) ?>')">
        ⬆ Nộp bài
      </button>
      <?php else: ?>
      <a href="/student/assignment-detail.php?id=<?= $hw['my_submission_id'] ?>"
         class="btn-upload" style="font-size:13px;padding:6px 14px;background:linear-gradient(135deg,#059669,#047857);text-decoration:none">
        👁 Xem bài đã nộp
      </a>
      <?php endif; ?>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- Submit Modal -->
<div class="modal-overlay" id="submitOverlay" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:1000;align-items:center;justify-content:center;padding:1rem">
  <div class="modal" style="max-width:480px;width:100%">
    <div class="modal-head">
      <div><h2>Nộp bài tập</h2><p id="submitHwTitle" style="font-size:13px;color:var(--muted-fg)"></p></div>
      <button class="close-btn" id="closeSubmit" type="button">✕</button>
    </div>
    <div class="modal-body">
      <form method="post" enctype="multipart/form-data" id="submitForm">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="submit_homework">
        <input type="hidden" name="homework_id" id="submitHwId">
        <div class="field">
          <label>Tiêu đề bài nộp <span style="color:#f87171">*</span></label>
          <input type="text" name="title" id="submitTitle" placeholder="VD: Bài làm chương 3" required />
        </div>
        <div class="field">
          <label>Ghi chú (tuỳ chọn)</label>
          <textarea name="description" rows="2" placeholder="Ghi chú cho giáo viên…"></textarea>
        </div>
        <div class="field">
          <label>File bài làm <span style="color:#f87171">*</span></label>
          <div class="dropzone" id="submitDropzone">
            <div id="submitDropzoneDefault">
              <div class="dropzone-icon">⬆</div>
              <p>Kéo file vào đây hoặc <span onclick="document.getElementById('submitFile').click()">duyệt file</span></p>
              <small>PDF, DOCX, PPTX, XLSX, JPG, PNG, ZIP — tối đa 50 MB</small>
            </div>
            <div class="file-preview" id="submitFilePreview" style="display:none"></div>
            <input type="file" id="submitFile" name="file" style="display:none"
                   accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.jpg,.jpeg,.png,.gif,.zip,.rar,.txt" />
          </div>
        </div>
        <button class="btn-submit" id="submitBtn" type="submit" disabled>⬆ Nộp bài</button>
      </form>
    </div>
  </div>
</div>

<script>
function openSubmit(id, title) {
  document.getElementById('submitHwId').value    = id;
  document.getElementById('submitHwTitle').textContent = title;
  document.getElementById('submitTitle').value   = '';
  document.getElementById('submitOverlay').style.display = 'flex';
}
document.getElementById('closeSubmit').addEventListener('click', () => {
  document.getElementById('submitOverlay').style.display = 'none';
});
document.getElementById('submitOverlay').addEventListener('click', e => {
  if (e.target === document.getElementById('submitOverlay'))
    document.getElementById('submitOverlay').style.display = 'none';
});

/* File picker for submit modal */
const submitFile    = document.getElementById('submitFile');
const submitPreview = document.getElementById('submitFilePreview');
const submitDefault = document.getElementById('submitDropzoneDefault');
const submitBtn     = document.getElementById('submitBtn');
const submitDrop    = document.getElementById('submitDropzone');

submitFile.addEventListener('change', () => {
  if (submitFile.files[0]) {
    const f = submitFile.files[0];
    submitPreview.innerHTML = `<div class="file-info"><div class="file-icon-wrap"><span class="file-icon">📎</span></div><div><div class="file-name">${f.name}</div><div class="file-size">${(f.size/1024/1024).toFixed(2)} MB</div></div></div>`;
    submitPreview.style.display = 'flex';
    submitDefault.style.display = 'none';
    submitBtn.disabled = false;
  }
});
submitDrop.addEventListener('dragover', e => { e.preventDefault(); submitDrop.classList.add('dragover'); });
submitDrop.addEventListener('dragleave', () => submitDrop.classList.remove('dragover'));
submitDrop.addEventListener('drop', e => {
  e.preventDefault(); submitDrop.classList.remove('dragover');
  if (e.dataTransfer.files[0]) {
    submitFile.files = e.dataTransfer.files;
    submitFile.dispatchEvent(new Event('change'));
  }
});
</script>

<?php require ROOT_DIR . '/includes/footer.php'; ?>
