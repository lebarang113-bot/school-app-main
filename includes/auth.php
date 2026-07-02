<?php
function is_logged_in(): bool {
    return !empty($_SESSION['user_id']);
}

function is_admin(): bool {
    return is_logged_in() && ($_SESSION['user_role'] ?? '') === 'admin';
}

function is_teacher(): bool {
    return is_logged_in() && ($_SESSION['user_role'] ?? '') === 'teacher';
}

function is_student(): bool {
    return is_logged_in() && ($_SESSION['user_role'] ?? '') === 'student';
}

function is_staff(): bool {
    return is_logged_in() && in_array($_SESSION['user_role'] ?? '', ['teacher', 'admin'], true);
}

function require_login(): void {
    if (!is_logged_in()) {
        set_flash('error', 'Vui lòng đăng nhập để tiếp tục.');
        redirect('/login.php');
    }
}

function require_student(): void {
    require_login();
    if (!is_student()) {
        redirect(is_admin() ? '/admin/dashboard.php' : '/lecturer/dashboard.php');
    }
}

function require_teacher(): void {
    if (!is_teacher()) {
        set_flash('error', 'Bạn không có quyền truy cập trang này.');
        redirect('/login.php');
    }
}

function require_admin(): void {
    if (!is_admin()) {
        set_flash('error', 'Bạn không có quyền truy cập trang này.');
        redirect('/admin/login.php');
    }
}

function current_user(): array {
    if (!is_logged_in()) return [];
    return [
        'id'         => $_SESSION['user_id'],
        'username'   => $_SESSION['username']   ?? '',
        'full_name'  => $_SESSION['full_name']  ?? '',
        'role'       => $_SESSION['user_role']  ?? 'student',
        'student_id' => $_SESSION['student_id'] ?? null,
        'class'      => $_SESSION['user_class'] ?? null,
        'email'      => $_SESSION['email']      ?? null,
    ];
}

function login_user(array $row): void {
    session_regenerate_id(true);
    $_SESSION['user_id']    = $row['id'];
    $_SESSION['username']   = $row['username'];
    $_SESSION['full_name']  = $row['full_name'];
    $_SESSION['user_role']  = $row['role'];
    $_SESSION['student_id'] = $row['student_id'] ?? null;
    $_SESSION['user_class'] = $row['class']       ?? null;
    $_SESSION['email']      = $row['email']       ?? null;
}

function logout_user(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function role_home(): string {
    if (is_admin())   return '/admin/dashboard.php';
    if (is_teacher()) return '/lecturer/dashboard.php';
    return '/student/assignments.php';
}
