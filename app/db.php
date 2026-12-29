<?php
// Local portfolio build. Keep secrets outside the document root.
$socket = getenv('PANTRY_DB_SOCKET');
$host = getenv('PANTRY_DB_HOST') ?: '127.0.0.1';
$port = getenv('PANTRY_DB_PORT') ?: '3306';
$target = $socket ? "unix_socket=$socket" : "host=$host;port=$port";
$db = getenv('PANTRY_DB_NAME') ?: 'pantry_demo';
try {
    $pdo = new PDO("mysql:$target;dbname=$db;charset=utf8mb4",
        getenv('PANTRY_DB_USER'), getenv('PANTRY_DB_PASSWORD'), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES => false
        ]);
} catch (PDOException $e) {
    http_response_code(503);
    exit('Database unavailable. Check the local configuration.');
}
