<?php
// Detect if running locally on XAMPP or live on hosting
$is_localhost = in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1', '::1']) || ($_SERVER['HTTP_HOST'] ?? '') === 'localhost';

if ($is_localhost) {
    // Local XAMPP Database Settings
    $host = '127.0.0.1';
    $db = 'elbuvette_db';
    $user = 'root';
    $pass = 'Amine123';
} else {
    // Live InfinityFree Database Settings
    $host = 'sql109.infinityfree.com';
    $db = 'if0_42041579_elbuvette_db';
    $user = 'if0_42041579';
    $pass = 'abT0n5eAcOQlDs'; // <-- Replace this with your actual vPanel password
}

$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    throw new \PDOException($e->getMessage(), (int) $e->getCode());
}
?>