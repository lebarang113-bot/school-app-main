<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$db = get_db();
$id = (int)($_GET['id'] ?? ($_POST['id'] ?? 0));
if (!$id) redirect('/admin/reports.php');

/* Handle reply/status POST */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Phiên làm việc hết hạn.');
    } else {
        $status = in_array($_POST['status'] ?? '', ['open','in_progress','resolved']) ? $_POST['status'] : 'open';
        $reply  = trim($_POST['reply'] ?? '');
        $stmt   = $db->prepare('UPDATE reports SET status=?, admin_reply=? WHERE id=?');
        $stmt->execute([$status, $reply ?: null, $id]);
        set_flash('success', 'Đã cập nhật báo cáo.');
    }
    redirect('/admin/report-view.php?id=' . $id);
}

/* Fetch report */
$stmt = $db->prepare(
    'SELECT r.*, u.full_name, u.student_id AS student_code, u.class
     FROM reports r LEFT JOIN users u ON r.student_id = u.id
     WHERE r.id = ?'
);
$stmt->execute([$id]);
$r = $stmt->fetch();
if (!$r) { set_flash('error', 'Không tìm thấy báo cáo.'); redirect('/admin/reports.php'); }

$STATUS_MAP = [
    'open'        => ['cls' => 'status-open',        'lbl' => '🔴 Mới'],
    'in_progress' => ['cls' => 'status-in_progress', 'lbl' => '⟳ Đang xử lý'],
    'resolved'    => ['cls' => 'status-resolved',    'lbl' => '✓ Giải quyết'],
];
$sm   = $STATUS_MAP[$r['status']] ?? ['cls' => '', 'lbl' => h($r['status'])];
$name = $r['full_name'] ?? $r['name'];
$fi   = get_file_icon(strtolower(pathinfo($r['file_name'] ?? '', PATHINFO_EXTENSION)));

$page_title = '🐛 Chi tiết báo cáo';
$active_nav = 'reports';
require __DIR__ . '/includes/header.php';
?>

<div style="margin-bottom:1rem">
  <a href="/admin/reports.php" style="color:#78716c;font-size:13px;text-decoration:none">← Danh sách báo cáo</a>
</div>

<div class="admin-detail-grid">

  <!-- Left: Report detail + Reply history -->
  <div>

    <div class="report-detail-card">
      <div class="report-detail-head">
        <h2><?= h($r['subject']) ?></h2>
        <p>Gửi bởi <?= h($name) ?><?= $r['student_code'] ? ' (' . h($r['student_code']) . ')' : '' ?> · <?= date('d/m/Y H:i', strtotime($r['created_at'])) ?></p>
      </div>
      <div class="report-detail-body">

        <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:1rem">
          <span class="status-badge <?= $sm['cls'] ?>"><?= $sm['lbl'] ?></span>
          <?php if ($r['email']): ?>
          <span class="status-badge" style="background:#ede9fe;color:#7c3aed">📧 <?= h($r['email']) ?></span>
          <?php endif; ?>
        </div>

        <div style="font-size:13px;color:#78716c;font-weight:600;text-transform:uppercase;letter-spacing:0.4px;margin-bottom:6px">Mô tả vấn đề</div>
        <div class="report-message-box"><?= h($r['description']) ?></div>

        <?php if ($r['file_name']): ?>
        <div style="margin-top:1rem">
          <div style="font-size:13px;color:#78716c;font-weight:600;text-transform:uppercase;letter-spacing:0.4px;margin-bottom:8px">File đính kèm</div>
          <div style="display:inline-flex;align-items:center;gap:8px;padding:10px 16px;background:#f5f3ef;border-radius:10px;color:#1c1917;font-size:14px;border:1px solid rgba(0,0,0,0.08)">
            <span style="font-size:20px"><?= $fi['icon'] ?></span>
            <div>
              <div style="font-weight:600"><?= h($r['file_name']) ?></div>
              <div style="font-size:12px;color:#78716c"><?= strtoupper(pathinfo($r['file_name'], PATHINFO_EXTENSION)) ?></div>
            </div>
          </div>
        </div>
        <?php endif; ?>

      </div>
    </div>

    <!-- Reply history -->
    <div class="info-block">
      <div class="info-block-head">💬 Lịch sử phản hồi</div>
      <div class="info-block-body">

        <div style="display:flex;gap:10px;align-items:flex-start;margin-bottom:12px">
          <div class="student-avatar" style="width:32px;height:32px;font-size:11px;flex-shrink:0"><?= h(get_initials($name)) ?></div>
          <div style="background:#f5f3ef;border-radius:0 12px 12px 12px;padding:10px 14px;flex:1">
            <div style="font-family:'Nunito',sans-serif;font-weight:700;font-size:13px;margin-bottom:2px"><?= h($name) ?></div>
            <div style="font-size:14px;line-height:1.5"><?= h(mb_substr($r['description'], 0, 200)) ?><?= mb_strlen($r['description']) > 200 ? '…' : '' ?></div>
            <div style="font-size:11px;color:#78716c;margin-top:4px"><?= date('d/m/Y H:i', strtotime($r['created_at'])) ?></div>
          </div>
        </div>

        <?php if ($r['admin_reply']): ?>
        <div style="display:flex;gap:10px;align-items:flex-start">
          <div class="student-avatar" style="width:32px;height:32px;font-size:11px;flex-shrink:0;background:linear-gradient(135deg,#4f46e5,#7c3aed)">AD</div>
          <div style="background:#ede9fe;border-radius:0 12px 12px 12px;padding:10px 14px;flex:1">
            <div style="font-family:'Nunito',sans-serif;font-weight:700;font-size:13px;margin-bottom:2px;color:#7c3aed">Administrator <span style="color:#4f46e5;font-size:11px">(Admin)</span></div>
            <div style="font-size:14px;line-height:1.5"><?= h($r['admin_reply']) ?></div>
            <div style="font-size:11px;color:#78716c;margin-top:4px"><?= date('d/m/Y H:i', strtotime($r['updated_at'])) ?></div>
          </div>
        </div>
        <?php else: ?>
        <div style="text-align:center;color:#78716c;font-size:12px;padding:1rem;border:2px dashed rgba(0,0,0,0.1);border-radius:10px">
          Chưa có phản hồi nào. Hãy gửi phản hồi đầu tiên.
        </div>
        <?php endif; ?>

      </div>
    </div>

  </div>

  <!-- Right: Action panel + Reporter info + Quick actions -->
  <div>

    <div class="info-block">
      <div class="info-block-head">✎ Xử lý báo cáo</div>
      <div class="info-block-body">
        <form method="post" id="mainReplyForm">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= $id ?>">

          <div style="margin-bottom:.875rem">
            <label class="admin-field-label">Cập nhật trạng thái</label>
            <select class="admin-select status-select" name="status" id="statusSelect">
              <option value="open"        <?= $r['status']==='open'        ? 'selected':'' ?>>🔴 Mới</option>
              <option value="in_progress" <?= $r['status']==='in_progress' ? 'selected':'' ?>>🟡 Đang xử lý</option>
              <option value="resolved"    <?= $r['status']==='resolved'    ? 'selected':'' ?>>✅ Đã giải quyết</option>
            </select>
          </div>

          <div style="margin-bottom:.875rem">
            <label class="admin-field-label">Nội dung phản hồi</label>
            <textarea class="admin-textarea" name="reply" rows="5"
                      placeholder="Nhập nội dung phản hồi gửi tới học sinh…"><?= h($r['admin_reply'] ?? '') ?></textarea>
          </div>

          <button type="submit" class="btn-save">📤 Gửi phản hồi</button>
        </form>
      </div>
    </div>

    <div class="info-block">
      <div class="info-block-head">👤 Thông tin học sinh</div>
      <div class="info-block-body">
        <div class="info-row">
          <span class="info-label">Họ tên</span>
          <span class="info-value">
            <div class="student-cell">
              <div class="student-avatar" style="width:28px;height:28px;font-size:10px"><?= h(get_initials($name)) ?></div>
              <strong><?= h($name) ?></strong>
            </div>
          </span>
        </div>
        <?php if ($r['student_code']): ?>
        <div class="info-row">
          <span class="info-label">Mã số HS</span>
          <span class="info-value"><code style="background:#f5f3ef;padding:2px 8px;border-radius:6px;font-size:12px"><?= h($r['student_code']) ?></code></span>
        </div>
        <?php endif; ?>
        <?php if ($r['class']): ?>
        <div class="info-row">
          <span class="info-label">Lớp</span>
          <span class="info-value"><?= h($r['class']) ?></span>
        </div>
        <?php endif; ?>
        <div class="info-row">
          <span class="info-label">Email</span>
          <span class="info-value">
            <a href="mailto:<?= h($r['email']) ?>" style="color:#4f46e5;text-decoration:none;font-size:13px"><?= h($r['email']) ?></a>
          </span>
        </div>
        <div class="info-row">
          <span class="info-label">Ngày gửi</span>
          <span class="info-value"><?= date('d/m/Y H:i', strtotime($r['created_at'])) ?></span>
        </div>
      </div>
    </div>

    <div class="info-block">
      <div class="info-block-head">⚡ Thao tác nhanh</div>
      <div class="info-block-body" style="display:flex;flex-direction:column;gap:8px">
        <button type="button" class="btn-save" style="background:linear-gradient(135deg,#16a34a,#15803d)"
                onclick="document.getElementById('statusSelect').value='resolved';document.getElementById('mainReplyForm').submit()">
          ✅ Đánh dấu đã giải quyết
        </button>
        <button type="button" class="btn-save" style="background:linear-gradient(135deg,#d97706,#b45309)"
                onclick="document.getElementById('statusSelect').value='in_progress';document.getElementById('mainReplyForm').submit()">
          🟡 Đánh dấu đang xử lý
        </button>
        <a href="/admin/reports.php" style="display:block;text-align:center;padding:10px;border-radius:10px;background:#f5f3ef;color:#78716c;text-decoration:none;font-family:'Nunito',sans-serif;font-weight:700;font-size:14px">
          ← Quay lại danh sách
        </a>
      </div>
    </div>

  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
