<?php
session_start();
header("Content-Type: application/json");

require_once "db.php";

// must be logged in
if (!isset($_SESSION["user_id"])) {
    echo json_encode([
        "error" => "not_logged_in"
    ]);
    exit;
}

$userId = $_SESSION["user_id"];

$data = json_decode(file_get_contents("php://input"), true);

if (!$data || !isset($data["won"])) {
    echo json_encode([
        "error" => "invalid_request"
    ]);
    exit;
}

$won = $data["won"];

try {
    // get current values
    $stmt = $pdo->prepare("SELECT streak, best_streak FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    $streak = (int)$user["streak"];
    $best = (int)$user["best_streak"];

    // update logic
    if ($won) {
        $streak += 1;

        if ($streak > $best) {
            $best = $streak;
        }
    } else {
        $streak = 0;
    }

    // save back to DB
    $update = $pdo->prepare("
        UPDATE users
        SET streak = ?, best_streak = ?
        WHERE id = ?
    ");

    $update->execute([$streak, $best, $userId]);

    echo json_encode([
        "streak" => $streak,
        "best_streak" => $best
    ]);

} catch (Exception $e) {
    echo json_encode([
        "error" => "db_error",
        "message" => $e->getMessage()
    ]);
}
?>