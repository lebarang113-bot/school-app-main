<?php
require_once __DIR__ . '/../includes/bootstrap.php';

if (is_admin()) redirect('/admin/dashboard.php');

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Phiên làm việc hết hạn.';
    } else {
        $db = get_db();
        $ip = $_SERVER['REMOTE_ADDR'];

        if (!check_login_rate($db, $ip)) {
            $error = 'Quá nhiều lần thử. Vui lòng thử lại sau 15 phút.';
        } else {
            $username = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';

            $stmt = $db->prepare("SELECT * FROM users WHERE username = ? AND role = 'admin' LIMIT 1");
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                clear_login_attempts($db, $ip);
                login_user($user);
                redirect('/admin/dashboard.php');
            } else {
                record_login_fail($db, $ip);
                $error = 'Sai tên đăng nhập hoặc mật khẩu.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Login – <?= APP_NAME ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Nunito:wght@600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">
</head>
<body class="admin-login-page">

<div class="admin-login-card">
  <div class="admin-login-head">
    <div style="width:52px;height:52px;border-radius:14px;background:linear-gradient(135deg,#4f46e5,#7c3aed);margin:0 auto;display:flex;align-items:center;justify-content:center;font-size:24px;">🛡️</div>
    <h1>Quản trị viên</h1>
    <p>AssignmentHub Admin Panel</p>
  </div>

  <div class="admin-login-body">
    <?php if ($error): ?>
    <div class="admin-flash admin-flash-error"><?= h($error) ?></div>
    <?php endif; ?>
    <?= flash_html() ?>

    <form method="post">
      <?= csrf_field() ?>
      <div class="admin-field">
        <label for="username">Tên đăng nhập</label>
        <input type="text" id="username" name="username" placeholder=""
               autocomplete="username" required value="<?= h($_POST['username'] ?? '') ?>" />
      </div>
      <div class="admin-field" style="margin-top:.875rem">
        <label for="password">Mật khẩu</label>
        <input type="password" id="password" name="password"
               placeholder="" autocomplete="current-password" required />
      </div>
      <button type="submit" class="btn-admin-login" style="margin-top:1.25rem">🔑 Đăng nhập</button>
    </form>
  </div>

  <div class="admin-login-footer">
    <a href="/login.php" style="color:#57534e;font-size:11px;text-decoration:none">← Về trang đăng nhập</a>
  </div>
</div>

</body>
</html>
