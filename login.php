<?php
require_once __DIR__ . '/includes/bootstrap.php';

if (is_logged_in()) redirect(role_home());

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Phiên làm việc hết hạn. Vui lòng thử lại.';
    } else {
        $db  = get_db();
        $ip  = $_SERVER['REMOTE_ADDR'];

        if (!check_login_rate($db, $ip)) {
            $error = 'Quá nhiều lần thử. Vui lòng thử lại sau 15 phút.';
        } else {
            $username = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';

            $stmt = $db->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                clear_login_attempts($db, $ip);
                login_user($user);
                redirect(role_home());
            } else {
                record_login_fail($db, $ip);
                $error = 'Tên đăng nhập hoặc mật khẩu không đúng.';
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
  <title>Đăng nhập – <?= APP_NAME ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Nunito:wght@600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body class="auth-page">

<div class="auth-card">
  <div class="auth-head">
    <div class="logo-icon" style="width:52px;height:52px;border-radius:14px;background:rgba(255,255,255,0.2);margin:0 auto 12px;font-size:26px;display:flex;align-items:center;justify-content:center;">🎓</div>
    <h1>Chào mừng trở lại</h1>
    <p>Đăng nhập để nộp và quản lý bài tập</p>
  </div>

  <div class="auth-body">
    <?php if ($error): ?>
    <div class="flash flash-error"><?= h($error) ?></div>
    <?php endif; ?>
    <?= flash_html() ?>

    <form method="post">
      <?= csrf_field() ?>
      <div class="field">
        <label for="username">Tên đăng nhập</label>
        <input type="text" id="username" name="username"
               placeholder="Nhập tên đăng nhập…"
               autocomplete="username" required
               value="<?= h($_POST['username'] ?? '') ?>" />
      </div>
      <div class="field" style="margin-top:.75rem">
        <label for="password">Mật khẩu</label>
        <input type="password" id="password" name="password"
               placeholder="Nhập mật khẩu…"
               autocomplete="current-password" required />
      </div>
      <button type="submit" class="btn-submit" style="margin-top:1.25rem">Đăng nhập</button>
    </form>
  </div>

  <div class="auth-footer">
    <p>Chưa có tài khoản? <a href="/register.php">Đăng ký</a></p>
  </div>
</div>

</body>
</html>
