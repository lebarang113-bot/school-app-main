<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_student();

$user = current_user();
$db   = get_db();

$id = (int)($_GET['id'] ?? 0);
if (!$id) redirect('/student/assignments.php');

$stmt = $db->prepare(
    'SELECT a.*, u.full_name, u.student_id AS student_code, u.class
     FROM assignments a
     JOIN users u ON a.student_id = u.id
     WHERE a.id = ? AND a.student_id = ?'
);
$stmt->execute([$id, $user['id']]);
$a = $stmt->fetch();
if (!$a) { set_flash('error', 'Không tìm thấy bài tập.'); redirect('/student/assignments.php'); }

/* ── Handle new comment POST ── */
$comment_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['content'])) {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $comment_error = 'Phiên làm việc hết hạn.';
    } else {
        $content = trim($_POST['content'] ?? '');
        if ($content === '') {
            $comment_error = 'Nội dung bình luận không được trống.';
        } else {
            /* ── INTENTIONAL Stored XSS: content stored and displayed raw ── */
            $db->prepare(
                'INSERT INTO comments (assignment_id, user_id, content) VALUES (?, ?, ?)'
            )->execute([$id, $user['id'], $content]);
            redirect('/student/assignment-detail.php?id=' . $id);
        }
    }
}

/* ── Fetch comments ── */
$stmt = $db->prepare(
    'SELECT c.*, u.full_name, u.role
     FROM comments c
     JOIN users u ON c.user_id = u.id
     WHERE c.assignment_id = ?
     ORDER BY c.created_at ASC'
);
$stmt->execute([$id]);
$comments = $stmt->fetchAll();

$st       = get_status_info($a['status']);
$fi       = get_file_icon($a['file_ext'] ?? '');
$initials = get_initials($user['full_name']);

$page_title = h($a['title']) . ' – ' . APP_NAME;
require ROOT_DIR . '/includes/header.php';
?>

<a href="/student/assignments.php" class="back-link">← Quay lại danh sách bài tập</a>

<div class="detail-card">
  <div class="detail-head">
    <div style="display:flex;align-items:center;gap:10px;margin-bottom:8px">
      <div class="file-icon-box" style="width:40px;height:40px;border-radius:10px;font-size:20px;display:flex;align-items:center;justify-content:center;background:<?= h($fi['bg']) ?>"><?= $fi['icon'] ?></div>
      <h1><?= h($a['title']) ?></h1>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
      <span class="badge <?= h($st['cls']) ?>"><?= $st['icon'] ?> <?= h($st['label']) ?></span>
    </div>
  </div>

  <div class="detail-body">
    <div class="detail-meta">
      <div class="detail-meta-item">
        <span class="detail-meta-label">Môn học</span>
        <span class="detail-meta-value"><?= h($a['subject']) ?></span>
      </div>
      <div class="detail-meta-item">
        <span class="detail-meta-label">Ngày nộp</span>
        <span class="detail-meta-value"><?= date('d/m/Y H:i', strtotime($a['submitted_at'])) ?></span>
      </div>
      <div class="detail-meta-item">
        <span class="detail-meta-label">Tên file</span>
        <span class="detail-meta-value"><?= h($a['file_name'] ?? '—') ?></span>
      </div>
      <div class="detail-meta-item">
        <span class="detail-meta-label">Kích thước</span>
        <span class="detail-meta-value"><?= format_file_size((int)($a['file_size'] ?? 0)) ?></span>
      </div>
      <div class="detail-meta-item">
        <span class="detail-meta-label">Điểm số</span>
        <span class="detail-meta-value" style="color:var(--primary);font-size:1.1rem"><?= h($a['grade'] ?? '—') ?></span>
      </div>
    </div>

    <div>
      <div style="font-size:13px;color:var(--muted-fg);font-weight:600;text-transform:uppercase;letter-spacing:0.4px;margin-bottom:6px">Mô tả</div>
      <div class="description-block"><?= h($a['description'] ?: 'Không có mô tả.') ?></div>
    </div>

    <div style="margin-top:1.25rem;display:flex;gap:10px;flex-wrap:wrap">
      <?php if ($a['file_path'] && file_exists($a['file_path'])): ?>
      <a href="/download.php?id=<?= $id ?>" class="download-btn">⬇ Tải xuống file bài tập</a>
      <?php endif; ?>
      <a href="/student/report.php" class="btn-outline" style="font-size:14px">🐛 Báo cáo vấn đề</a>
    </div>

    <?php if ($a['status'] === 'graded' && $a['teacher_comment']): ?>
    <div class="teacher-comment">
      <div class="teacher-comment-label">💬 Nhận xét của giáo viên</div>
      <p><?= h($a['teacher_comment']) ?></p>
    </div>
    <?php endif; ?>
  </div>
</div>

<!-- Comments -->
<div class="detail-card">
  <div class="detail-head" style="padding:1rem 1.5rem">
    <h1 style="font-size:1rem;font-weight:700">💬 Bình luận &amp; Thảo luận</h1>
  </div>
  <div class="detail-body">
    <div class="comments-section">
      <div class="comments-list">
        <?php if (empty($comments)): ?>
        <p style="color:var(--muted-fg);font-size:14px;text-align:center;padding:1rem">Chưa có bình luận nào.</p>
        <?php endif; ?>
        <?php foreach ($comments as $c): ?>
        <?php $ci = get_initials($c['full_name']); $isAdmin = $c['role'] === 'admin'; ?>
        <div class="comment-item">
          <div class="comment-avatar <?= $isAdmin ? 'admin-av' : '' ?>"><?= h($ci) ?></div>
          <div class="comment-bubble">
            <div class="comment-author"><?= h($c['full_name']) ?><?= $isAdmin ? ' <span style="color:#4f46e5;font-size:11px">(Admin)</span>' : '' ?></div>
            <div class="comment-text"><?= h($c['content']) ?></div>
            <div class="comment-time"><?= time_ago($c['created_at']) ?></div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>

      <?php if ($comment_error): ?>
      <div class="flash flash-error" style="margin:0.5rem 0"><?= h($comment_error) ?></div>
      <?php endif; ?>

      <form class="comment-form" method="post">
        <?= csrf_field() ?>
        <div class="comment-avatar" style="width:32px;height:32px;border-radius:50%;background:var(--primary-grad);color:white;font-size:11px;font-family:'Nunito',sans-serif;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0;"><?= h($initials) ?></div>
        <textarea name="content" id="commentInput" rows="2" placeholder="Viết bình luận hoặc đặt câu hỏi…"></textarea>
        <button type="submit" class="comment-send">Gửi →</button>
      </form>
    </div>
  </div>
</div>

<?php require ROOT_DIR . '/includes/footer.php'; ?>
