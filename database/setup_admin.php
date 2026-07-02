<?php

require_once __DIR__ . '/../config/db.php';

$accounts = [
    ['username' => 'admin',        'password' => 'Admin@123'],
    ['username' => 'longnguyen',   'password' => 'Student@123'],
    ['username' => 'minhpham',     'password' => 'Student@123'],
    ['username' => 'thuyle',       'password' => 'Student@123'],
    ['username' => 'anhduong',     'password' => 'Student@123'],
    ['username' => 'gv_toan',      'password' => 'Teacher@123'],
    ['username' => 'gv_vatly',     'password' => 'Teacher@123'],
    ['username' => 'gv_hoahoc',    'password' => 'Teacher@123'],
    ['username' => 'gv_sinhhoc',   'password' => 'Teacher@123'],
    ['username' => 'gv_nguvan',    'password' => 'Teacher@123'],
    ['username' => 'gv_tienganh',  'password' => 'Teacher@123'],
    ['username' => 'gv_lichsu',    'password' => 'Teacher@123'],
    ['username' => 'gv_dialy',     'password' => 'Teacher@123'],
    ['username' => 'gv_tinhoc',    'password' => 'Teacher@123'],
    ['username' => 'gv_gdcd',      'password' => 'Teacher@123'],
    ['username' => 'gv_theduc',    'password' => 'Teacher@123'],
    ['username' => 'gv_kinhte',    'password' => 'Teacher@123'],
];

$db = get_db();
$st = $db->prepare('UPDATE users SET password = ? WHERE username = ?');
foreach ($accounts as $acc) {
    $hash = password_hash($acc['password'], PASSWORD_BCRYPT);
    $st->execute([$hash, $acc['username']]);
    echo "✓ Set password for: {$acc['username']}<br>\n";
}
echo "<br><strong>Done! DELETE this file now.</strong>\n";
