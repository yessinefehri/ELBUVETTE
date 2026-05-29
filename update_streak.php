<?php
session_start();
header("Content-Type: application/json");
require_once "db.php";

if (!isset($_SESSION["user_id"])) {
    echo json_encode(["error" => "not_logged_in"]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);
if (!$data || !isset($data["won"])) {
    echo json_encode(["error" => "invalid_request"]);
    exit;
}

$userId = $_SESSION["user_id"];
$won = (bool)$data["won"];

try {
    $stmt = $pdo->prepare("SELECT streak, best_streak FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    $streak = $won ? (int)$user["streak"] + 1 : 0;
    $best = max((int)$user["best_streak"], $streak);

    $update = $pdo->prepare("UPDATE users SET streak = ?, best_streak = ? WHERE id = ?");
    $update->execute([$streak, $best, $userId]);

    echo json_encode([
        "streak" => $streak,
        "best_streak" => $best
    ]);
} catch (Exception $e) {
    echo json_encode(["error" => "db_error", "message" => $e->getMessage()]);
}
?>