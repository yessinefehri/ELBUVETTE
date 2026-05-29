<?php
require_once "db.php";
header("Content-Type: application/json");

$gameType = $_GET["game"] ?? "chkoba";
$full = isset($_GET["full"]) && $_GET["full"] == "1";

$allowed = ['chkoba', 'rami', 'belote'];
if (!in_array($gameType, $allowed)) {
    $gameType = 'chkoba';
}

$limit = $full ? "" : "LIMIT 5";

$stmt = $pdo->prepare("
    SELECT u.username, l.total_points, l.wins, l.losses, l.games_played
    FROM leaderboard l
    JOIN users u ON u.id = l.player_id
    WHERE l.game_type = ? AND u.role != 'admin'
    ORDER BY l.total_points DESC
    $limit
");
$stmt->execute([$gameType]);

echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
?>