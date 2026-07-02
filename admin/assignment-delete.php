<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$id = (int)($_GET['id'] ?? 0);
if (!$id) redirect('/admin/assignments.php');

$db   = get_db();
$stmt = $db->prepare('SELECT file_path FROM assignments WHERE id = ?');
$stmt->execute([$id]);
$row = $stmt->fetch();

if ($row) {
    if ($row['file_path'] && file_exists($row['file_path'])) {
        unlink($row['file_path']);
    }
    $db->prepare('DELETE FROM assignments WHERE id = ?')->execute([$id]);
    set_flash('success', 'Đã xoá bài tập.');
} else {
    set_flash('error', 'Không tìm thấy bài tập.');
}

redirect('/admin/assignments.php');
