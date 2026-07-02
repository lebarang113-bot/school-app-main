<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$type = $_GET['type'] ?? 'assignment';
$id   = (int)($_GET['id'] ?? 0);
$db   = get_db();
$user = current_user();

/* ── Homework file download ── */
if ($type === 'homework') {
    if (!$id) redirect(role_home());
    $stmt = $db->prepare('SELECT * FROM homework WHERE id = ?');
    $stmt->execute([$id]);
    $hw = $stmt->fetch();
    if (!$hw || !$hw['file_path'] || !file_exists($hw['file_path'])) {
        set_flash('error', 'File không tồn tại.');
        redirect(role_home());
    }
    $mime = mime_content_type($hw['file_path']) ?: 'application/octet-stream';
    header('Content-Type: ' . $mime);
    header('Content-Disposition: attachment; filename="' . rawurlencode($hw['file_name'] ?? 'download') . '"');
    header('Content-Length: ' . filesize($hw['file_path']));
    readfile($hw['file_path']);
    exit;
}

if (!$id) redirect(role_home());

/* Students can only download their own assignments */
if (is_student()) {
    $stmt = $db->prepare('SELECT * FROM assignments WHERE id = ? AND student_id = ?');
    $stmt->execute([$id, $user['id']]);
} else {
    $stmt = $db->prepare('SELECT * FROM assignments WHERE id = ?');
    $stmt->execute([$id]);
}

$row = $stmt->fetch();

if (!$row || !$row['file_path'] || !file_exists($row['file_path'])) {
    set_flash('error', 'File không tồn tại.');
    redirect(role_home());
}

$mime = mime_content_type($row['file_path']) ?: 'application/octet-stream';
header('Content-Type: ' . $mime);
header('Content-Disposition: attachment; filename="' . rawurlencode($row['file_name'] ?? 'download') . '"');
header('Content-Length: ' . filesize($row['file_path']));
readfile($row['file_path']);
exit;
