<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

header('Content-Type: application/javascript; charset=UTF-8');
header('Cache-Control: private, max-age=3600');
readfile(ROOT_DIR . '/assets/js/admin.js');
exit;
