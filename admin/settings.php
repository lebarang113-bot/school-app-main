<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$db    = get_db();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Phiên làm việc hết hạn.';
    } else {
        $fields = ['site_name', 'site_tagline', 'footer_text'];
        $stmt   = $db->prepare("INSERT INTO settings (`key`,`value`) VALUES (?,?) ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)");
        foreach ($fields as $f) {
            $val = trim($_POST[$f] ?? '');
            if ($val !== '') $stmt->execute([$f, $val]);
        }
        /* Reload settings into global so current page reflects changes */
        $GLOBALS['_SITE_SETTINGS'] = $db->query("SELECT `key`,`value` FROM settings")->fetchAll(PDO::FETCH_KEY_PAIR);
        set_flash('success', 'Đã lưu cài đặt trang web.');
        redirect('/admin/settings.php');
    }
}

$page_title = 'Cài đặt trang web';
$active_nav = 'settings';
require __DIR__ . '/includes/header.php';
?>

<div class="admin-page-header">
  <div>
    <div class="admin-page-title">Cài đặt trang web</div>
    <div class="admin-page-sub">Tuỳ chỉnh tên, slogan và chân trang hiển thị với người dùng</div>
  </div>
</div>

<?php if ($error): ?><div class="flash flash-error"><?= h($error) ?></div><?php endif; ?>

<div class="admin-card" style="max-width:680px">
  <form method="post" style="padding:1.5rem;display:flex;flex-direction:column;gap:1.25rem">
    <?= csrf_field() ?>

    <div>
      <label class="admin-field-label">Tên trang web <span style="color:#dc2626">*</span></label>
      <input class="admin-input" type="text" name="site_name"
             value="<?= h(get_setting('site_name', 'AssignmentHub')) ?>"
             placeholder="AssignmentHub" required />
      <div style="font-size:12px;color:#78716c;margin-top:4px">Hiển thị trên thanh điều hướng, tab trình duyệt và logo.</div>
    </div>

    <div>
      <label class="admin-field-label">Slogan / Mô tả ngắn</label>
      <input class="admin-input" type="text" name="site_tagline"
             value="<?= h(get_setting('site_tagline', '')) ?>"
             placeholder="Nền tảng quản lý bài tập học đường" />
      <div style="font-size:12px;color:#78716c;margin-top:4px">Hiển thị phía dưới logo trong sidebar.</div>
    </div>

    <div>
      <label class="admin-field-label">Văn bản chân trang (footer)</label>
      <input class="admin-input" type="text" name="footer_text"
             value="<?= h(get_setting('footer_text', '')) ?>"
             placeholder="© 2026 AssignmentHub. Bảo lưu mọi quyền." />
      <div style="font-size:12px;color:#78716c;margin-top:4px">Hiển thị ở cuối trang dành cho học sinh và giáo viên.</div>
    </div>

    <!-- Preview -->
    <div style="background:#f5f3ef;border-radius:12px;padding:1rem 1.25rem;border:1px solid var(--border)">
      <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#78716c;margin-bottom:.75rem">Xem trước</div>
      <div style="display:flex;align-items:center;gap:10px;margin-bottom:6px">
        <div style="width:36px;height:36px;border-radius:10px;background:linear-gradient(135deg,#4f46e5,#7c3aed);display:flex;align-items:center;justify-content:center;font-size:18px">🎓</div>
        <div>
          <div style="font-family:'Nunito',sans-serif;font-weight:800;font-size:15px" id="prev_name"><?= h(get_setting('site_name', 'AssignmentHub')) ?></div>
          <div style="font-size:11px;color:#78716c" id="prev_tagline"><?= h(get_setting('site_tagline', '')) ?></div>
        </div>
      </div>
      <div style="border-top:1px solid var(--border);margin-top:.5rem;padding-top:.5rem;font-size:12px;color:#78716c" id="prev_footer"><?= h(get_setting('footer_text', '')) ?></div>
    </div>

    <div>
      <button type="submit" class="btn-save">💾 Lưu cài đặt</button>
    </div>
  </form>
</div>

<script>
document.querySelector('[name=site_name]').addEventListener('input', function() {
  document.getElementById('prev_name').textContent = this.value || 'AssignmentHub';
});
document.querySelector('[name=site_tagline]').addEventListener('input', function() {
  document.getElementById('prev_tagline').textContent = this.value;
});
document.querySelector('[name=footer_text]').addEventListener('input', function() {
  document.getElementById('prev_footer').textContent = this.value;
});
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
