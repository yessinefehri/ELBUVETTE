<?php
$host = '127.0.0.1';
$db = 'elbuvette_db';
$user = 'root';
$pass = 'Amine123'; // Default XAMPP password is empty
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
    if ($e->getCode() == 1049) {
        die("Error: Database 'elbuvette_db' does not exist. Please import setup.sql using phpMyAdmin.");
    }
    throw new \PDOException($e->getMessage(), (int) $e->getCode());
}
?>