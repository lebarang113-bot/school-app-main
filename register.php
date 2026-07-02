<?php
require_once __DIR__ . '/includes/bootstrap.php';

if (is_logged_in()) redirect(role_home());

$error  = '';
$fields = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Phiên làm việc hết hạn. Vui lòng thử lại.';
    } elseif (!check_rate_limit(get_db(), $_SERVER['REMOTE_ADDR'], 'register', 3, 900)) {
        $error = 'Bạn đã đăng ký quá nhiều lần. Vui lòng thử lại sau 15 phút.';
    } else {
        $fields = [
            'full_name'  => trim($_POST['full_name']  ?? ''),
            'student_id' => trim($_POST['student_id'] ?? ''),
            'class'      => trim($_POST['class']      ?? ''),
            'email'      => trim($_POST['email']      ?? ''),
            'username'   => trim($_POST['username']   ?? ''),
            'password'   => $_POST['password']         ?? '',
            'confirm'    => $_POST['confirm_password'] ?? '',
        ];

        if (in_array('', $fields, true)) {
            $error = 'Vui lòng điền đầy đủ tất cả thông tin.';
        } elseif (strlen($fields['password']) < 8) {
            $error = 'Mật khẩu phải có ít nhất 8 ký tự.';
        } elseif ($fields['password'] !== $fields['confirm']) {
            $error = 'Mật khẩu xác nhận không khớp.';
        } else {
            $db = get_db();
            $checks = [
                ['username',   $fields['username'],   'Tên đăng nhập đã tồn tại.'],
                ['email',      $fields['email'],      'Email đã được sử dụng.'],
                ['student_id', $fields['student_id'], 'Mã số học sinh đã tồn tại.'],
            ];
            foreach ($checks as [$col, $val, $msg]) {
                $st = $db->prepare("SELECT id FROM users WHERE `$col` = ? LIMIT 1");
                $st->execute([$val]);
                if ($st->fetch()) { $error = $msg; break; }
            }

            if (!$error) {
                $hash = password_hash($fields['password'], PASSWORD_BCRYPT);
                $db->prepare(
                    'INSERT INTO users (username, email, password, full_name, student_id, class, role)
                     VALUES (?, ?, ?, ?, ?, ?, "student")'
                )->execute([
                    $fields['username'], $fields['email'], $hash,
                    $fields['full_name'], $fields['student_id'], $fields['class'],
                ]);
                record_rate_limit($db, $_SERVER['REMOTE_ADDR'], 'register');
                set_flash('success', 'Đăng ký thành công! Vui lòng đăng nhập.');
                redirect('/login.php');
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
  <title>Đăng ký – <?= APP_NAME ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Nunito:wght@600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body class="auth-page">

<div class="auth-card wide">
  <div class="auth-head">
    <div class="logo-icon" style="width:52px;height:52px;border-radius:14px;background:rgba(255,255,255,0.2);margin:0 auto 12px;font-size:26px;display:flex;align-items:center;justify-content:center;">📝</div>
    <h1>Tạo tài khoản</h1>
    <p>Đăng ký để bắt đầu nộp bài tập trực tuyến</p>
  </div>

  <div class="auth-body">
    <?php if ($error): ?>
    <div class="flash flash-error"><?= h($error) ?></div>
    <?php endif; ?>

    <form method="post">
      <?= csrf_field() ?>

      <div class="field">
        <label for="full_name">Họ và tên <span style="color:var(--error)">*</span></label>
        <input type="text" id="full_name" name="full_name" placeholder="Nguyễn Văn A"
               value="<?= h($fields['full_name'] ?? '') ?>" required />
      </div>

      <div class="field-row" style="margin-top:.75rem">
        <div class="field">
          <label for="student_id">Mã số học sinh <span style="color:var(--error)">*</span></label>
          <input type="text" id="student_id" name="student_id" placeholder="HS001"
                 value="<?= h($fields['student_id'] ?? '') ?>" required />
        </div>
        <div class="field">
          <label for="class">Lớp <span style="color:var(--error)">*</span></label>
          <input type="text" id="class" name="class" placeholder="12A1"
                 value="<?= h($fields['class'] ?? '') ?>" required />
        </div>
      </div>

      <div class="field" style="margin-top:.75rem">
        <label for="email">Email <span style="color:var(--error)">*</span></label>
        <input type="email" id="email" name="email" placeholder="hocsinh@school.edu.vn"
               value="<?= h($fields['email'] ?? '') ?>" required />
      </div>

      <div class="field-row" style="margin-top:.75rem">
        <div class="field">
          <label for="username">Tên đăng nhập <span style="color:var(--error)">*</span></label>
          <input type="text" id="username" name="username" placeholder="nguyenvana"
                 autocomplete="username" value="<?= h($fields['username'] ?? '') ?>" required />
        </div>
        <div class="field">
          <label>&nbsp;</label>
          <p style="font-size:12px;color:var(--muted-fg);padding-top:10px">Chỉ dùng chữ thường, số và dấu gạch dưới</p>
        </div>
      </div>

      <div class="field-row" style="margin-top:.75rem">
        <div class="field">
          <label for="password">Mật khẩu <span style="color:var(--error)">*</span></label>
          <input type="password" id="password" name="password"
                 placeholder="Tối thiểu 8 ký tự" autocomplete="new-password" required />
        </div>
        <div class="field">
          <label for="confirm_password">Xác nhận mật khẩu <span style="color:var(--error)">*</span></label>
          <input type="password" id="confirm_password" name="confirm_password"
                 placeholder="Nhập lại mật khẩu" autocomplete="new-password" required />
        </div>
      </div>

      <button type="submit" class="btn-submit" style="margin-top:1.25rem">✅ Tạo tài khoản</button>
    </form>
  </div>

  <div class="auth-footer">
    <p>Đã có tài khoản? <a href="/login.php">Đăng nhập</a></p>
  </div>
</div>

</body>
</html>
