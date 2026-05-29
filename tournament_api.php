<?php
session_start();
header('Content-Type: application/json');
require_once 'db.php';

$data = json_decode(file_get_contents('php://input'), true);
$action = $_SERVER['REQUEST_METHOD'] === 'GET' ? ($_GET['action'] ?? '') : ($data['action'] ?? '');

try {
    if ($action === 'list') {
        $stmt = $pdo->query("SELECT t.*, (SELECT COUNT(*) FROM tournament_players tp WHERE tp.tournament_id = t.id) as player_count FROM tournaments t ORDER BY t.start_time ASC");
        echo json_encode(['status' => 'success', 'tournaments' => $stmt->fetchAll()]);
    }

    elseif ($action === 'get_one') {
        $tournamentId = (int)($_GET['id'] ?? $data['id'] ?? 0);
        $stmt = $pdo->prepare("SELECT t.*, (SELECT COUNT(*) FROM tournament_players tp WHERE tp.tournament_id = t.id) as player_count FROM tournaments t WHERE t.id = ?");
        $stmt->execute([$tournamentId]);
        $tournament = $stmt->fetch();

        if (!$tournament) {
            echo json_encode(['status' => 'error', 'message' => 'Tournament not found']);
            exit;
        }

        $stmt = $pdo->prepare("SELECT u.id, u.username, tp.registered_at FROM tournament_players tp JOIN users u ON u.id = tp.player_id WHERE tp.tournament_id = ? ORDER BY tp.registered_at ASC");
        $stmt->execute([$tournamentId]);
        $players = $stmt->fetchAll();

        $stmt = $pdo->prepare("SELECT tm.*, u1.username as player1_name, u2.username as player2_name, uw.username as winner_name FROM tournament_matches tm JOIN users u1 ON u1.id = tm.player1_id JOIN users u2 ON u2.id = tm.player2_id LEFT JOIN users uw ON uw.id = tm.winner_id WHERE tm.tournament_id = ? ORDER BY tm.round_number ASC, tm.id ASC");
        $stmt->execute([$tournamentId]);
        $matches = $stmt->fetchAll();

        echo json_encode([
            'status' => 'success',
            'tournament' => $tournament,
            'players' => $players,
            'matches' => $matches
        ]);
    }

    elseif ($action === 'register') {
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['status' => 'error', 'message' => 'You must be logged in']);
            exit;
        }

        $tournamentId = (int)($data['tournament_id'] ?? 0);
        $playerId = $_SESSION['user_id'];

        $stmt = $pdo->prepare('SELECT * FROM tournaments WHERE id = ?');
        $stmt->execute([$tournamentId]);
        $tournament = $stmt->fetch();

        if (!$tournament) {
            echo json_encode(['status' => 'error', 'message' => 'Tournament not found']);
            exit;
        }

        if ($tournament['status'] !== 'upcoming') {
            echo json_encode(['status' => 'error', 'message' => 'Registration is closed']);
            exit;
        }

        $stmt = $pdo->prepare('SELECT COUNT(*) as cnt FROM tournament_players WHERE tournament_id = ?');
        $stmt->execute([$tournamentId]);
        $count = (int)$stmt->fetch()['cnt'];

        if ($count >= $tournament['max_players']) {
            echo json_encode(['status' => 'error', 'message' => 'Tournament is full']);
            exit;
        }

        $stmt = $pdo->prepare('SELECT id FROM tournament_players WHERE tournament_id = ? AND player_id = ?');
        $stmt->execute([$tournamentId, $playerId]);
        if ($stmt->fetch()) {
            echo json_encode(['status' => 'error', 'message' => 'Already registered']);
            exit;
        }

        $stmt = $pdo->prepare('SELECT coins FROM users WHERE id = ?');
        $stmt->execute([$playerId]);
        $userCoins = (int)$stmt->fetch()['coins'];

        if ($userCoins < $tournament['entry_fee']) {
            echo json_encode(['status' => 'error', 'message' => 'Not enough a3wed w9id (entry fee is ' . $tournament['entry_fee'] . ')']);
            exit;
        }

        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('INSERT INTO tournament_players (tournament_id, player_id) VALUES (?, ?)');
            $stmt->execute([$tournamentId, $playerId]);
            
            $stmt = $pdo->prepare('UPDATE users SET coins = coins - ? WHERE id = ?');
            $stmt->execute([$tournament['entry_fee'], $playerId]);
            
            $pdo->commit();
            echo json_encode(['status' => 'success', 'message' => 'Registered successfully']);
        } catch (Exception $e) {
            $pdo->rollBack();
            echo json_encode(['status' => 'error', 'message' => 'Registration failed']);
        }
    }

    elseif ($action === 'unregister') {
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['status' => 'error', 'message' => 'You must be logged in']);
            exit;
        }

        $tournamentId = (int)($data['tournament_id'] ?? 0);
        $playerId = $_SESSION['user_id'];

        $stmt = $pdo->prepare('SELECT entry_fee, status FROM tournaments WHERE id = ?');
        $stmt->execute([$tournamentId]);
        $tournament = $stmt->fetch();

        if ($tournament && $tournament['status'] === 'upcoming') {
            try {
                $pdo->beginTransaction();
                $stmt = $pdo->prepare('DELETE FROM tournament_players WHERE tournament_id = ? AND player_id = ?');
                $stmt->execute([$tournamentId, $playerId]);
                
                if ($stmt->rowCount() > 0) {
                    $stmt = $pdo->prepare('UPDATE users SET coins = coins + ? WHERE id = ?');
                    $stmt->execute([$tournament['entry_fee'], $playerId]);
                }
                
                $pdo->commit();
                echo json_encode(['status' => 'success', 'message' => 'Registration cancelled and fee refunded']);
            } catch (Exception $e) {
                $pdo->rollBack();
                echo json_encode(['status' => 'error', 'message' => 'Unregistration failed']);
            }
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Cannot unregister now']);
        }
    }

    elseif ($action === 'create') {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
            echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
            exit;
        }

        $name = trim($data['name'] ?? '');
        $gameType = $data['game_type'] ?? 'chkoba';
        $maxPlayers = (int)($data['max_players'] ?? 8);
        $startTime = $data['start_time'] ?? '';
        $prize = trim($data['prize'] ?? '');
        $entryFee = (int)($data['entry_fee'] ?? 0);
        $prizeCoins = (int)($data['prize_coins'] ?? 0);

        if (!$name || !$startTime) {
            echo json_encode(['status' => 'error', 'message' => 'Name and start time are required']);
            exit;
        }

        $stmt = $pdo->prepare('INSERT INTO tournaments (name, game_type, max_players, start_time, entry_fee, prize_coins, prize) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$name, $gameType, $maxPlayers, $startTime, $entryFee, $prizeCoins, $prize]);
        echo json_encode(['status' => 'success', 'id' => $pdo->lastInsertId()]);
    }

    elseif ($action === 'delete') {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
            echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
            exit;
        }

        $tournamentId = (int)($data['id'] ?? 0);
        $stmt = $pdo->prepare('DELETE FROM tournaments WHERE id = ?');
        $stmt->execute([$tournamentId]);
        echo json_encode(['status' => 'success']);
    }

    else {
        echo json_encode(['status' => 'error', 'message' => 'Unknown action']);
    }
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>
