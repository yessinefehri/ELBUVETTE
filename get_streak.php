<?php
session_start();
header("Content-Type: application/json");
require_once "db.php";

if (!isset($_SESSION["user_id"])) {
    echo json_encode(["error" => "not_logged_in"]);
    exit;
}

$stmt = $pdo->prepare("SELECT streak, best_streak FROM users WHERE id = ?");
$stmt->execute([$_SESSION["user_id"]]);
$user = $stmt->fetch();

echo json_encode([
    "streak" => (int)$user["streak"],
    "best_streak" => (int)$user["best_streak"]
]);
?>