<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_student();

$user  = current_user();
$db    = get_db();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Phiên làm việc hết hạn.';
    } else {
        $subject     = trim($_POST['subject']     ?? '');
        $description = trim($_POST['description'] ?? '');
        $priority    = trim($_POST['priority']    ?? 'medium');

        if (!$subject || !$description) {
            $error = 'Vui lòng nhập tiêu đề và mô tả vấn đề.';
        } else {
            $file_path = $file_name = null;

            if (!empty($_FILES['attachment']['name'])) {
                $upload = safe_upload(
                    $_FILES['attachment'],
                    UPLOAD_DIR . '/reports',
                    REPORT_ALLOWED_EXTS,
                    MAX_REPORT_BYTES
                );
                if (!$upload['ok']) {
                    $error = $upload['msg'];
                } else {
                    $file_path = $upload['path'];
                    $file_name = $upload['file_name'];
                }
            }

            if (!$error) {
                $db->prepare(
                    'INSERT INTO reports (student_id, name, email, subject, description, file_path, file_name, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, "open")'
                )->execute([
                    $user['id'], $user['full_name'], $user['email'] ?? '',
                    $subject, $description, $file_path, $file_name,
                ]);
                set_flash('success', 'Báo cáo đã được gửi. Chúng tôi sẽ phản hồi sớm nhất!');
                redirect('/student/report.php');
            }
        }
    }
}

/* Past reports by this student */
$stmt = $db->prepare('SELECT * FROM reports WHERE student_id = ? ORDER BY created_at DESC');
$stmt->execute([$user['id']]);
$past_reports = $stmt->fetchAll();

$STATUS_LABEL = ['open' => '🔴 Mới', 'in_progress' => '🟡 Đang xử lý', 'resolved' => '✅ Đã giải quyết'];
$STATUS_CLS   = ['open' => 'badge-red', 'in_progress' => 'badge-amber', 'resolved' => 'badge-green'];

$page_title = 'Báo cáo lỗi – ' . APP_NAME;
require ROOT_DIR . '/includes/header.php';
?>

<section class="page-header">
  <div>
    <h1>Báo cáo lỗi</h1>
    <p>Gửi báo cáo lỗi hoặc góp ý cho quản trị viên</p>
  </div>
  <a href="/student/assignments.php" class="btn-outline">← Quay lại bài tập</a>
</section>

<div class="form-card">
  <?php if ($error): ?>
  <div class="flash flash-error"><?= h($error) ?></div>
  <?php endif; ?>

  <form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>

    <div class="field">
      <label>Họ tên</label>
      <input type="text" value="<?= h($user['full_name']) ?>" disabled />
    </div>

    <div class="field" style="margin-top:.75rem">
      <label>Email</label>
      <input type="text" value="<?= h($user['email'] ?? '') ?>" disabled />
    </div>

    <div class="field" style="margin-top:.75rem">
      <label for="subject">Tiêu đề vấn đề <span style="color:var(--error)">*</span></label>
      <input type="text" id="subject" name="subject"
             placeholder="Mô tả ngắn gọn vấn đề bạn gặp phải…"
             value="<?= h($_POST['subject'] ?? '') ?>" required />
    </div>

    <div class="field" style="margin-top:.75rem">
      <label for="description">Mô tả chi tiết <span style="color:var(--error)">*</span></label>
      <textarea id="description" name="description" rows="5"
                placeholder="Mô tả chi tiết lỗi, bước tái hiện, kết quả mong đợi…"
                data-maxlength="1000" data-counter="descCounter"
                required><?= h($_POST['description'] ?? '') ?></textarea>
      <div class="char-counter" id="descCounter">0/1000</div>
    </div>

    <div class="field" style="margin-top:.75rem">
      <label>File đính kèm (tuỳ chọn)</label>
      <div class="report-dropzone" id="reportDropzone">
        <div id="reportDropzoneDefault">
          <div class="dropzone-icon">📎</div>
          <p>Kéo file vào đây hoặc <span onclick="document.getElementById('reportFileInput').click()">duyệt file</span></p>
          <small>JPG, PNG, PDF, DOC, DOCX — tối đa 10 MB</small>
        </div>
        <div class="file-preview" id="reportFilePreview" style="display:none"></div>
        <input type="file" id="reportFileInput" name="attachment" style="display:none"
               accept=".jpg,.jpeg,.png,.pdf,.doc,.docx" />
      </div>
    </div>

    <div class="field" style="margin-top:.75rem">
      <label for="priority">Mức độ ưu tiên</label>
      <select id="priority" name="priority">
        <option value="low">🟢 Thấp</option>
        <option value="medium" selected>🟡 Trung bình</option>
        <option value="high">🔴 Cao</option>
      </select>
    </div>

    <button type="submit" class="btn-submit" style="margin-top:1.25rem">📤 Gửi báo cáo</button>
  </form>
</div>

<?php if ($past_reports): ?>
<section class="page-header" style="margin-top:2.5rem">
  <div><h2 style="font-size:1.1rem">📋 Báo cáo đã gửi</h2></div>
</section>

<div style="display:flex;flex-direction:column;gap:12px">
  <?php foreach ($past_reports as $r): ?>
  <?php $s = $r['status']; ?>
  <div class="report-info">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:8px">
      <div>
        <strong><?= h($r['subject']) ?></strong>
        <div style="font-size:12px;color:var(--muted-fg);margin-top:2px"><?= time_ago($r['created_at']) ?></div>
      </div>
      <span class="badge <?= $STATUS_CLS[$s] ?? 'badge-gray' ?>"><?= $STATUS_LABEL[$s] ?? h($s) ?></span>
    </div>
    <p style="font-size:14px;color:var(--fg);margin-top:8px;line-height:1.5"><?= h(mb_substr($r['description'], 0, 200)) ?><?= mb_strlen($r['description']) > 200 ? '…' : '' ?></p>
    <?php if ($r['admin_reply']): ?>
    <div class="teacher-comment" style="margin-top:10px">
      <div class="teacher-comment-label">💬 Phản hồi từ Admin</div>
      <p><?= h($r['admin_reply']) ?></p>
    </div>
    <?php endif; ?>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php require ROOT_DIR . '/includes/footer.php'; ?>
