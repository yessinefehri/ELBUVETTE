<?php
session_start();
header('Content-Type: application/json');
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Not logged in']);
    exit;
}

$playerId = $_SESSION['user_id'];
$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    echo json_encode(['status' => 'error', 'message' => 'No data']);
    exit;
}

$gameType = $data['game_type'] ?? 'chkoba';
$playerScore = (int)($data['player_score'] ?? 0);
$botScore = (int)($data['bot_score'] ?? 0);
$won = $data['won'] ? 1 : 0;
$rounds = $data['rounds'] ?? [];

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare('INSERT INTO games (player_id, game_type, player_score, bot_score, won) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$playerId, $gameType, $playerScore, $botScore, $won]);
    $gameId = $pdo->lastInsertId();

    foreach ($rounds as $index => $round) {
        $stmt = $pdo->prepare('INSERT INTO game_rounds (game_id, round_number, player_round_score, bot_round_score, player_chkobas, bot_chkobas) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            $gameId,
            $index + 1,
            (int)($round['player_score'] ?? 0),
            (int)($round['bot_score'] ?? 0),
            (int)($round['player_chkobas'] ?? 0),
            (int)($round['bot_chkobas'] ?? 0)
        ]);
    }

    $pointsEarned = $won ? 3 : 1;

    $stmt = $pdo->prepare('SELECT id FROM leaderboard WHERE player_id = ? AND game_type = ?');
    $stmt->execute([$playerId, $gameType]);
    $existing = $stmt->fetch();

    if ($existing) {
        $stmt = $pdo->prepare('UPDATE leaderboard SET total_points = total_points + ?, wins = wins + ?, losses = losses + ?, games_played = games_played + 1 WHERE player_id = ? AND game_type = ?');
        $stmt->execute([$pointsEarned, $won ? 1 : 0, $won ? 0 : 1, $playerId, $gameType]);
    } else {
        $stmt = $pdo->prepare('INSERT INTO leaderboard (player_id, game_type, total_points, wins, losses, games_played) VALUES (?, ?, ?, ?, ?, 1)');
        $stmt->execute([$playerId, $gameType, $pointsEarned, $won ? 1 : 0, $won ? 0 : 1]);
    }

    $pdo->commit();

    echo json_encode([
        'status' => 'success',
        'game_id' => $gameId,
        'points_earned' => $pointsEarned
    ]);
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>
