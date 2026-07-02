<?php
function h(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function get_setting(string $key, string $default = ''): string {
    return $GLOBALS['_SITE_SETTINGS'][$key] ?? $default;
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function redirect(string $url): never {
    header('Location: ' . $url);
    exit;
}

function set_flash(string $type, string $msg): void {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function get_flash(): array {
    $flash = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flash;
}

function flash_html(): string {
    $flash = get_flash();
    if (empty($flash)) return '';
    $cls = $flash['type'] === 'success' ? 'flash-success' : 'flash-error';
    return '<div class="flash ' . $cls . '">' . h($flash['msg']) . '</div>';
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . h(csrf_token()) . '">';
}

function format_file_size(int $bytes): string {
    if ($bytes >= 1048576) return round($bytes / 1048576, 1) . ' MB';
    if ($bytes >= 1024)    return round($bytes / 1024)       . ' KB';
    return $bytes . ' B';
}

function time_ago(string $datetime): string {
    $diff = time() - strtotime($datetime);
    if ($diff < 60)     return 'vừa xong';
    if ($diff < 3600)   return floor($diff / 60)   . ' phút trước';
    if ($diff < 86400)  return floor($diff / 3600)  . ' giờ trước';
    if ($diff < 604800) return floor($diff / 86400) . ' ngày trước';
    return date('d/m/Y', strtotime($datetime));
}

function get_initials(string $name): string {
    $parts       = array_values(array_filter(explode(' ', trim($name))));
    $last        = mb_substr(array_pop($parts) ?? '', 0, 1);
    $second_last = mb_substr(array_pop($parts) ?? '', 0, 1);
    return mb_strtoupper($second_last . $last);
}

function get_status_info(string $status): array {
    return match($status) {
        'submitted' => ['label' => 'Đã nộp',  'cls' => 'badge-blue',  'icon' => '✓'],
        'graded'    => ['label' => 'Đã chấm', 'cls' => 'badge-green', 'icon' => '★'],
        'late'      => ['label' => 'Trễ hạn', 'cls' => 'badge-red',   'icon' => '⚠'],
        'draft'     => ['label' => 'Nháp',    'cls' => 'badge-gray',  'icon' => '○'],
        default     => ['label' => $status,   'cls' => 'badge-gray',  'icon' => '•'],
    };
}

function get_file_icon(string $ext): array {
    return match(strtolower($ext)) {
        'pdf'              => ['icon' => '📄', 'bg' => '#fee2e2'],
        'doc','docx'       => ['icon' => '📝', 'bg' => '#dbeafe'],
        'xls','xlsx'       => ['icon' => '📊', 'bg' => '#dcfce7'],
        'ppt','pptx'       => ['icon' => '📽', 'bg' => '#fef9c3'],
        'jpg','jpeg',
        'png','gif'        => ['icon' => '🖼', 'bg' => '#ede9fe'],
        'zip','rar'        => ['icon' => '📦', 'bg' => '#f0fdf4'],
        default            => ['icon' => '📎', 'bg' => '#e8e5de'],
    };
}

function check_rate_limit(PDO $db, string $ip, string $action = 'login', int $max = 5, int $window = 900): bool {
    return true; // rate limit disabled
}

function record_rate_limit(PDO $db, string $ip, string $action = 'login'): void {
    $db->prepare('INSERT INTO login_attempts (ip, action) VALUES (?, ?)')->execute([$ip, $action]);
    $db->prepare('DELETE FROM login_attempts WHERE attempted_at < DATE_SUB(NOW(), INTERVAL 1 HOUR)')->execute();
}

function clear_rate_limit(PDO $db, string $ip, string $action = 'login'): void {
    $db->prepare('DELETE FROM login_attempts WHERE ip = ? AND action = ?')->execute([$ip, $action]);
}

/* Backwards-compatible aliases */
function check_login_rate(PDO $db, string $ip): bool { return check_rate_limit($db, $ip, 'login'); }
function record_login_fail(PDO $db, string $ip): void { record_rate_limit($db, $ip, 'login'); }
function clear_login_attempts(PDO $db, string $ip): void { clear_rate_limit($db, $ip, 'login'); }

function safe_upload(array $file, string $dest_dir, array $allowed_exts, int $max_bytes): array {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $msgs = [
            UPLOAD_ERR_INI_SIZE  => 'File vượt quá giới hạn server.',
            UPLOAD_ERR_FORM_SIZE => 'File vượt quá giới hạn form.',
            UPLOAD_ERR_NO_FILE   => 'Chưa chọn file.',
            UPLOAD_ERR_PARTIAL   => 'Upload không hoàn chỉnh.',
        ];
        return ['ok' => false, 'msg' => $msgs[$file['error']] ?? 'Lỗi upload.'];
    }

    if ($file['size'] > $max_bytes) {
        return ['ok' => false, 'msg' => 'File quá lớn. Tối đa ' . format_file_size($max_bytes) . '.'];
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed_exts, true)) {
        return ['ok' => false, 'msg' => 'Loại file không được phép: .' . h($ext)];
    }

    $finfo    = new finfo(FILEINFO_MIME_TYPE);
    $mime     = $finfo->file($file['tmp_name']);
    $mime_map = [
        'pdf'  => ['application/pdf'],
        'doc'  => ['application/msword','application/octet-stream'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
        'xls'  => ['application/vnd.ms-excel','application/octet-stream'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        'ppt'  => ['application/vnd.ms-powerpoint','application/octet-stream'],
        'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation'],
        'jpg'  => ['image/jpeg'], 'jpeg' => ['image/jpeg'],
        'png'  => ['image/png'],  'gif'  => ['image/gif'],
        'zip'  => ['application/zip','application/x-zip','application/x-zip-compressed','application/octet-stream'],
        'rar'  => ['application/x-rar-compressed','application/vnd.rar','application/octet-stream'],
        'txt'  => ['text/plain'],
    ];

    if (isset($mime_map[$ext]) && !in_array($mime, $mime_map[$ext], true)) {
        return ['ok' => false, 'msg' => 'Nội dung file không khớp với định dạng.'];
    }

    if (!is_dir($dest_dir)) mkdir($dest_dir, 0755, true);

    $safe   = preg_replace('/[^a-zA-Z0-9._-]/', '_', pathinfo($file['name'], PATHINFO_FILENAME));
    $unique = time() . '_' . bin2hex(random_bytes(4)) . '_' . $safe . '.' . $ext;
    $dest   = rtrim($dest_dir, '/') . '/' . $unique;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return ['ok' => false, 'msg' => 'Không thể lưu file. Kiểm tra quyền thư mục.'];
    }

    return [
        'ok'        => true,
        'path'      => $dest,
        'file_name' => $file['name'],
        'file_size' => (int)$file['size'],
        'file_ext'  => $ext,
        'stored'    => $unique,
    ];
}
