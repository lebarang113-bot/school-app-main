<?php
function get_db(): PDO {
    static $pdo = null;
    if ($pdo !== null) return $pdo;

    $host    = $_ENV['DB_HOST']    ?? '127.0.0.1';
    $name    = $_ENV['DB_NAME']    ?? 'school_hub';
    $charset = $_ENV['DB_CHARSET'] ?? 'utf8mb4';
    $dsn     = "mysql:host=$host;dbname=$name;charset=$charset";
    try {
        $pdo = new PDO($dsn, $_ENV['DB_USER'] ?? 'root', $_ENV['DB_PASS'] ?? '', [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        die('<h1 style="font-family:sans-serif;color:#dc2626">Lỗi kết nối CSDL</h1><p>' .
            htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>');
    }
    return $pdo;
}
