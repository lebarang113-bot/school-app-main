<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_student();

$user  = current_user();
$db    = get_db();
$error = '';

/* Fetch teachers for dropdown */
$teachers = $db->query("SELECT id, full_name, subject FROM users WHERE role='teacher' ORDER BY subject")->fetchAll();

/* Handle upload POST */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Phiên làm việc hết hạn.';
    } else {
        $title       = trim($_POST['title']       ?? '');
        $subject     = trim($_POST['subject']     ?? '');
        $description = trim($_POST['description'] ?? '');
        $teacher_id  = (int)($_POST['teacher_id'] ?? 0);

        if (!$title || !$subject || !$teacher_id) {
            $error = 'Vui lòng nhập tiêu đề, chọn môn học và chọn giáo viên.';
        } elseif (empty($_FILES['file']['name'])) {
            $error = 'Vui lòng chọn file bài tập.';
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
                     (title, subject, description, file_path, file_name, file_size, file_ext, student_id, teacher_id, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, "submitted")'
                )->execute([
                    $title, $subject, $description,
                    $upload['path'], $upload['file_name'],
                    $upload['file_size'], $upload['file_ext'],
                    $user['id'], $teacher_id,
                ]);
                set_flash('success', 'Nộp bài thành công!');
                redirect('/student/assignments.php');
            }
        }
    }
}

/* Fetch this student's assignments (with teacher name) */
$stmt = $db->prepare(
    'SELECT a.*, t.full_name AS teacher_name, t.subject AS teacher_subject
     FROM assignments a
     LEFT JOIN users t ON a.teacher_id = t.id
     WHERE a.student_id = ?
     ORDER BY a.submitted_at DESC'
);
$stmt->execute([$user['id']]);
$rows = $stmt->fetchAll();

$assignments_json = [];
foreach ($rows as $r) {
    $assignments_json[] = [
        'id'            => (int)$r['id'],
        'title'         => $r['title'],
        'subject'       => $r['subject'],
        'fileName'      => $r['file_name'] ?? '',
        'fileSize'      => format_file_size((int)($r['file_size'] ?? 0)),
        'fileExt'       => $r['file_ext'] ?? '',
        'status'        => $r['status'],
        'grade'         => $r['grade'],
        'date'          => date('d/m/Y', strtotime($r['submitted_at'])),
        'description'   => $r['description'] ?? '',
        'teacherName'   => $r['teacher_name'] ?? '',
        'teacherSubject'=> $r['teacher_subject'] ?? '',
    ];
}

$page_title   = 'Bài tập của tôi – ' . APP_NAME;
$page_scripts = '<script>window.__PHP_ASSIGNMENTS = ' .
    json_encode($assignments_json, JSON_UNESCAPED_UNICODE) . ';</script>';

require ROOT_DIR . '/includes/header.php';
?>

<?php if ($error): ?>
<div class="flash flash-error"><?= h($error) ?></div>
<?php endif; ?>

<section class="page-header">
  <div>
    <h1>Bài tập của tôi</h1>
    <p>Theo dõi, quản lý và nộp bài tập của bạn</p>
  </div>
  <button class="btn-upload" id="openModal">⬆ Nộp bài tập</button>
</section>

<section class="stats">
  <div class="stat-card"><div class="stat-icon indigo">📚</div><div><div class="stat-value" id="statTotal">0</div><div class="stat-label">Tổng bài</div></div></div>
  <div class="stat-card"><div class="stat-icon blue">✓</div><div><div class="stat-value" id="statSubmitted">0</div><div class="stat-label">Đã nộp</div></div></div>
  <div class="stat-card"><div class="stat-icon green">★</div><div><div class="stat-value" id="statGraded">0</div><div class="stat-label">Đã chấm</div></div></div>
  <div class="stat-card"><div class="stat-icon red">⚠</div><div><div class="stat-value" id="statLate">0</div><div class="stat-label">Trễ hạn</div></div></div>
</section>

<section class="filters">
  <div class="search-wrap">
    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
    <input class="input-field" id="search" type="text" placeholder="Tìm kiếm bài tập…" />
  </div>
  <div class="select-wrap">
    <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><line x1="4" y1="6" x2="20" y2="6"/><line x1="8" y1="12" x2="16" y2="12"/><line x1="10" y1="18" x2="14" y2="18"/></svg>
    <select class="input-field" id="subjectFilter">
      <option>Tất cả</option>
      <?php foreach (SUBJECTS as $s): ?>
      <option><?= h($s) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="tab-group" id="statusTabs">
    <button class="tab-btn active" data-status="all">Tất cả</button>
    <button class="tab-btn" data-status="submitted">Đã nộp</button>
    <button class="tab-btn" data-status="graded">Đã chấm</button>
    <button class="tab-btn" data-status="late">Trễ hạn</button>
    <button class="tab-btn" data-status="draft">Nháp</button>
  </div>
</section>

<div class="submissions" id="submissions"></div>
<div class="empty" id="empty">
  <div class="empty-icon">📚</div>
  <h3>Không tìm thấy bài tập</h3>
  <p>Thử thay đổi bộ lọc hoặc nộp bài tập mới.</p>
</div>

<div style="text-align:center;margin-top:2rem;padding-top:1.5rem;border-top:1px solid var(--border)">
  <a href="/student/report.php" style="color:var(--muted-fg);font-size:13px;text-decoration:none">🐛 Gặp sự cố? Gửi báo cáo lỗi</a>
</div>

<!-- Upload Modal -->
<div class="modal-overlay" id="modalOverlay">
  <div class="modal">
    <div class="modal-head">
      <div><h2>Nộp bài tập</h2><p>Upload file bài tập của bạn</p></div>
      <button class="close-btn" id="closeModal" type="button">✕</button>
    </div>
    <div class="modal-body">
      <form id="uploadForm" method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="field">
          <label>Tiêu đề bài tập <span style="color:#f87171">*</span></label>
          <input id="titleInput" name="title" type="text" placeholder="VD: Chương 5 – Phương trình bậc 2" required />
        </div>
        <div class="field">
          <label>Môn học <span style="color:#f87171">*</span></label>
          <select id="subjectInput" name="subject" required>
            <option value="">-- Chọn môn học --</option>
            <?php foreach (SUBJECTS as $s): ?>
            <option><?= h($s) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label>Gửi đến giáo viên <span style="color:#f87171">*</span></label>
          <select id="teacherInput" name="teacher_id" required>
            <option value="">-- Chọn giáo viên --</option>
            <?php foreach ($teachers as $t): ?>
            <option value="<?= $t['id'] ?>"><?= h($t['full_name']) ?><?= $t['subject'] ? ' – ' . h($t['subject']) : '' ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label>Mô tả (tuỳ chọn)</label>
          <textarea id="descInput" name="description" rows="2"
                    placeholder="Mô tả ngắn về bài tập…"
                    data-maxlength="300" data-counter="descCounter"></textarea>
          <div class="char-counter" id="descCounter">0/300</div>
        </div>
        <div class="field">
          <label>File bài tập <span style="color:#f87171">*</span></label>
          <div class="dropzone" id="dropzone">
            <div id="dropzoneDefault">
              <div class="dropzone-icon">⬆</div>
              <p>Kéo file vào đây hoặc <span onclick="document.getElementById('fileInput').click()">duyệt file</span></p>
              <small>PDF, DOCX, PPTX, XLSX, JPG, PNG, ZIP — tối đa 50 MB</small>
            </div>
            <div class="file-preview" id="filePreview" style="display:none"></div>
            <input type="file" id="fileInput" name="file" style="display:none"
                   accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.jpg,.jpeg,.png,.gif,.zip,.rar,.txt" />
          </div>
        </div>
        <button class="btn-submit" id="submitBtn" type="submit" disabled>⬆ Nộp bài tập</button>
      </form>
    </div>
  </div>
</div>

<?php require ROOT_DIR . '/includes/footer.php'; ?>
