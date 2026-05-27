<?php
require_once "db.php";

header("Content-Type: application/json");

$full = isset($_GET["full"]) && $_GET["full"] == "1";

if ($full) {
    $stmt = $pdo->prepare("
        SELECT username, best_streak
        FROM users
        WHERE role != 'admin'
        ORDER BY best_streak DESC
    ");
} else {
    $stmt = $pdo->prepare("
        SELECT username, best_streak
        FROM users
        WHERE role != 'admin'
        ORDER BY best_streak DESC
        LIMIT 5
    ");
}

$stmt->execute();

echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));