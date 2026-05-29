<?php
session_start();
header('Content-Type: application/json');
require_once 'db.php';

$playerId = isset($_GET['player_id']) ? (int)$_GET['player_id'] : ($_SESSION['user_id'] ?? null);

if (!$playerId) {
    echo json_encode(['status' => 'error', 'message' => 'No player specified']);
    exit;
}

try {
    $stmt = $pdo->prepare('SELECT id, username, email, role, coins, is_cheater, streak, best_streak, created_at FROM users WHERE id = ?');
    $stmt->execute([$playerId]);
    $player = $stmt->fetch();

    if (!$player) {
        echo json_encode(['status' => 'error', 'message' => 'Player not found']);
        exit;
    }

    $stmt = $pdo->prepare('SELECT game_type, total_points, wins, losses, games_played FROM leaderboard WHERE player_id = ?');
    $stmt->execute([$playerId]);
    $scores = $stmt->fetchAll();

    $scoresByGame = [];
    foreach ($scores as $row) {
        $scoresByGame[$row['game_type']] = [
            'total_points' => (int)$row['total_points'],
            'wins' => (int)$row['wins'],
            'losses' => (int)$row['losses'],
            'games_played' => (int)$row['games_played']
        ];
    }

    $stmt = $pdo->prepare('SELECT id, game_type, player_score, bot_score, won, played_at FROM games WHERE player_id = ? ORDER BY played_at DESC LIMIT 10');
    $stmt->execute([$playerId]);
    $recentGames = $stmt->fetchAll();

    foreach ($recentGames as &$game) {
        $game['won'] = (bool)$game['won'];
        $game['player_score'] = (int)$game['player_score'];
        $game['bot_score'] = (int)$game['bot_score'];
    }

    $stmt = $pdo->prepare('SELECT COUNT(*) as total_wins FROM games WHERE player_id = ? AND won = 1');
    $stmt->execute([$playerId]);
    $totalWins = (int)$stmt->fetch()['total_wins'];

    $stmt = $pdo->prepare('SELECT COUNT(*) as total_games FROM games WHERE player_id = ?');
    $stmt->execute([$playerId]);
    $totalGames = (int)$stmt->fetch()['total_games'];

    $stmt = $pdo->prepare('SELECT COUNT(*) as tournament_count FROM tournament_players WHERE player_id = ?');
    $stmt->execute([$playerId]);
    $tournamentCount = (int)$stmt->fetch()['tournament_count'];

    echo json_encode([
        'status' => 'success',
        'player' => $player,
        'scores' => $scoresByGame,
        'recent_games' => $recentGames,
        'total_wins' => $totalWins,
        'total_games' => $totalGames,
        'tournament_count' => $tournamentCount
    ]);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>
