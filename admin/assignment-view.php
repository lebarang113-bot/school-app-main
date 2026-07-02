<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$db = get_db();
$id = (int)($_GET['id'] ?? ($_POST['id'] ?? 0));
if (!$id) redirect('/admin/assignments.php');

/* Handle grade POST */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'grade') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Phiên làm việc hết hạn.');
    } else {
        $grade   = trim($_POST['grade']   ?? '');
        $status  = in_array($_POST['status'] ?? '', ['submitted','graded','late','draft']) ? $_POST['status'] : 'submitted';
        $comment = trim($_POST['teacher_comment'] ?? '');
        $stmt = $db->prepare('UPDATE assignments SET grade=?, status=?, teacher_comment=? WHERE id=?');
        $stmt->execute([$grade ?: null, $status, $comment ?: null, $id]);
        set_flash('success', 'Đã cập nhật điểm số và nhận xét.');
    }
    redirect('/admin/assignment-view.php?id=' . $id);
}

/* Handle comment POST */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'comment') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Phiên làm việc hết hạn.');
    } else {
        $content = trim($_POST['content'] ?? '');
        if ($content) {
            $admin = current_user();
            $stmt  = $db->prepare('INSERT INTO comments (assignment_id, user_id, content) VALUES (?, ?, ?)');
            $stmt->execute([$id, $admin['id'], $content]);
        }
    }
    redirect('/admin/assignment-view.php?id=' . $id);
}

/* Fetch assignment */
$stmt = $db->prepare(
    'SELECT a.*, u.full_name, u.student_id AS student_code, u.class, u.email
     FROM assignments a JOIN users u ON a.student_id = u.id
     WHERE a.id = ?'
);
$stmt->execute([$id]);
$a = $stmt->fetch();
if (!$a) { set_flash('error', 'Không tìm thấy bài tập.'); redirect('/admin/assignments.php'); }

/* Fetch comments */
$stmt = $db->prepare(
    'SELECT c.*, u.full_name, u.role
     FROM comments c JOIN users u ON c.user_id = u.id
     WHERE c.assignment_id = ?
     ORDER BY c.created_at ASC'
);
$stmt->execute([$id]);
$comments = $stmt->fetchAll();

$st = get_status_info($a['status']);
$fi = get_file_icon($a['file_ext'] ?? '');

$page_title = '📋 Chi tiết bài tập';
$active_nav = 'assignments';
require __DIR__ . '/includes/header.php';
?>

<div style="margin-bottom:1rem">
  <a href="/admin/assignments.php" style="color:#78716c;font-size:13px;text-decoration:none">← Danh sách bài tập</a>
</div>

<div class="admin-detail-grid">

  <!-- Left: Assignment info + Comments -->
  <div>

    <div class="info-block">
      <div style="background:linear-gradient(135deg,#4f46e5,#7c3aed);padding:1.25rem 1.5rem;color:white;border-radius:14px 14px 0 0">
        <div style="display:flex;align-items:center;gap:12px;margin-bottom:8px">
          <div style="width:44px;height:44px;border-radius:12px;background:rgba(255,255,255,0.2);display:flex;align-items:center;justify-content:center;font-size:22px;flex-shrink:0"><?= $fi['icon'] ?></div>
          <h2 style="font-family:'Nunito',sans-serif;font-weight:800;font-size:1.15rem"><?= h($a['title']) ?></h2>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap">
          <span class="status-badge status-<?= h($a['status']) ?>"><?= $st['icon'] ?> <?= h($st['label']) ?></span>
          <span class="status-badge" style="background:rgba(255,255,255,0.2);color:white"><?= h($a['subject']) ?></span>
        </div>
      </div>
      <div class="info-block-body">
        <div class="info-row">
          <span class="info-label">Học sinh</span>
          <span class="info-value">
            <div class="student-cell">
              <div class="student-avatar" style="width:28px;height:28px;font-size:10px"><?= h(get_initials($a['full_name'])) ?></div>
              <span><strong><?= h($a['full_name']) ?></strong> · <?= h($a['student_code'] ?? '—') ?> · <?= h($a['class'] ?? '—') ?></span>
            </div>
          </span>
        </div>
        <div class="info-row">
          <span class="info-label">Ngày nộp</span>
          <span class="info-value"><?= date('d/m/Y H:i', strtotime($a['submitted_at'])) ?></span>
        </div>
        <div class="info-row">
          <span class="info-label">File</span>
          <span class="info-value">
            <?php if ($a['file_name']): ?>
            <a href="/download.php?id=<?= $id ?>" style="display:inline-flex;align-items:center;gap:6px;color:#4f46e5;text-decoration:none;font-weight:600;font-size:13px">
              <?= $fi['icon'] ?> <?= h($a['file_name']) ?> <span style="color:#78716c;font-weight:400">(<?= format_file_size((int)($a['file_size'] ?? 0)) ?>)</span>
            </a>
            <?php else: ?>
            <span style="color:#78716c">—</span>
            <?php endif; ?>
          </span>
        </div>
        <div class="info-row">
          <span class="info-label">Mô tả</span>
          <span class="info-value" style="color:#78716c"><?= h($a['description'] ?: 'Không có mô tả.') ?></span>
        </div>
      </div>
    </div>

    <!-- Comments -->
    <div class="info-block">
      <div class="info-block-head">💬 Bình luận</div>
      <div class="info-block-body">
        <div style="display:flex;flex-direction:column;gap:12px;margin-bottom:1rem">
          <?php if (empty($comments)): ?>
          <p style="text-align:center;color:#78716c;font-size:14px;padding:1rem 0">Chưa có bình luận nào.</p>
          <?php endif; ?>
          <?php foreach ($comments as $c): $isAdmin = $c['role'] === 'admin'; ?>
          <div style="display:flex;gap:10px;align-items:flex-start">
            <div class="student-avatar" style="width:32px;height:32px;font-size:11px;flex-shrink:0<?= $isAdmin ? ';background:linear-gradient(135deg,#4f46e5,#7c3aed)' : '' ?>"><?= h(get_initials($c['full_name'])) ?></div>
            <div style="background:<?= $isAdmin ? '#ede9fe' : '#f5f3ef' ?>;border-radius:0 12px 12px 12px;padding:10px 14px;flex:1">
              <div style="font-family:'Nunito',sans-serif;font-weight:700;font-size:13px;margin-bottom:2px<?= $isAdmin ? ';color:#7c3aed' : '' ?>"><?= h($c['full_name']) ?><?= $isAdmin ? ' <span style="color:#4f46e5;font-size:11px">(Admin)</span>' : '' ?></div>
              <div style="font-size:14px"><?= h($c['content']) ?></div>
              <div style="font-size:11px;color:#78716c;margin-top:4px"><?= time_ago($c['created_at']) ?></div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>

        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="comment">
          <input type="hidden" name="id" value="<?= $id ?>">
          <textarea class="admin-textarea" name="content" style="min-height:60px" rows="2" placeholder="Thêm bình luận hoặc nhận xét…"></textarea>
          <div style="margin-top:8px;text-align:right">
            <button type="submit" class="btn-save" style="width:auto;padding:9px 20px">Gửi bình luận →</button>
          </div>
        </form>
      </div>
    </div>

  </div>

  <!-- Right: Grade panel + Download + Danger zone -->
  <div>

    <div class="info-block">
      <div class="info-block-head">✎ Chấm điểm</div>
      <div class="info-block-body">
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="grade">
          <input type="hidden" name="id" value="<?= $id ?>">

          <div style="margin-bottom:.875rem">
            <label class="admin-field-label">Trạng thái</label>
            <select class="admin-select status-select" name="status">
              <option value="submitted" <?= $a['status']==='submitted'?'selected':'' ?>>✓ Đã nộp</option>
              <option value="graded"    <?= $a['status']==='graded'   ?'selected':'' ?>>★ Đã chấm</option>
              <option value="late"      <?= $a['status']==='late'     ?'selected':'' ?>>⚠ Trễ hạn</option>
              <option value="draft"     <?= $a['status']==='draft'    ?'selected':'' ?>>○ Nháp</option>
            </select>
          </div>

          <div style="margin-bottom:.875rem">
            <label class="admin-field-label">Điểm số</label>
            <input type="text" class="admin-select" name="grade" value="<?= h($a['grade'] ?? '') ?>"
                   placeholder="VD: 9/10 hoặc 9.0"
                   style="font-family:'Nunito',sans-serif;font-weight:700;font-size:1.1rem;text-align:center" />
          </div>

          <div style="margin-bottom:.875rem">
            <label class="admin-field-label">Nhận xét của giáo viên</label>
            <textarea class="admin-textarea" name="teacher_comment" rows="4"><?= h($a['teacher_comment'] ?? '') ?></textarea>
          </div>

          <button type="submit" class="btn-save">💾 Lưu điểm &amp; nhận xét</button>
        </form>
      </div>
    </div>

    <?php if ($a['file_path'] && file_exists($a['file_path'])): ?>
    <div class="info-block">
      <div class="info-block-head">⬇ Tải xuống</div>
      <div class="info-block-body">
        <a href="/download.php?id=<?= $id ?>" style="display:flex;align-items:center;gap:8px;padding:10px 14px;background:#f5f3ef;border-radius:10px;text-decoration:none;color:#1c1917;font-size:14px">
          <span style="font-size:20px"><?= $fi['icon'] ?></span>
          <div>
            <div style="font-weight:600"><?= h($a['file_name']) ?></div>
            <div style="font-size:12px;color:#78716c"><?= format_file_size((int)$a['file_size']) ?> · <?= strtoupper(h($a['file_ext'] ?? '')) ?></div>
          </div>
          <span style="margin-left:auto;color:#4f46e5">⬇</span>
        </a>
      </div>
    </div>
    <?php endif; ?>

    <div class="info-block">
      <div class="info-block-head" style="color:#dc2626">⚠ Vùng nguy hiểm</div>
      <div class="info-block-body">
        <p style="font-size:13px;color:#78716c;margin-bottom:10px">Xoá bài tập này sẽ không thể khôi phục lại.</p>
        <a href="/admin/assignment-delete.php?id=<?= $id ?>"
           class="btn-confirm-delete"
           style="display:block;text-align:center;border-radius:10px;padding:9px;text-decoration:none"
           onclick="return confirm('Xoá bài tập này? Hành động không thể hoàn tác.')">
          🗑 Xoá bài tập
        </a>
      </div>
    </div>

  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
