<?php
session_start();
header('Content-Type: application/json');
require_once 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$action = $data['action'] ?? '';

try {
    if ($action === 'add') {
        $username = trim($data['username'] ?? '');
        $email = trim($data['email'] ?? '');
        $password = $data['password'] ?? '';
        $role = $data['role'] ?? 'user';

        if (!$username || !$email || !$password) {
            echo json_encode(['status' => 'error', 'message' => 'Fields cannot be empty.']);
            exit;
        }

        $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ? OR email = ?');
        $stmt->execute([$username, $email]);
        if ($stmt->fetch()) {
            echo json_encode(['status' => 'error', 'message' => 'Username or Email exists.']);
            exit;
        }

        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)');
        $stmt->execute([$username, $email, $hashed, $role]);
        echo json_encode(['status' => 'success']);
    }

    elseif ($action === 'toggle_cheater') {
        $id = (int)($data['id'] ?? 0);
        $status = (int)($data['status'] ?? 0);
        $stmt = $pdo->prepare('UPDATE users SET is_cheater = ? WHERE id = ?');
        $stmt->execute([$status, $id]);
        echo json_encode(['status' => 'success']);
    }

    elseif ($action === 'delete') {
        $id = (int)($data['id'] ?? 0);
        if ($id === $_SESSION['user_id']) {
            echo json_encode(['status' => 'error', 'message' => 'Cannot delete yourself.']);
            exit;
        }
        $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
        $stmt->execute([$id]);
        echo json_encode(['status' => 'success']);
    }

    elseif ($action === 'change_role') {
        $id = (int)($data['id'] ?? 0);
        $newRole = $data['new_role'] ?? 'user';

        if ($id === $_SESSION['user_id']) {
            echo json_encode(['status' => 'error', 'message' => 'Cannot change your own role.']);
            exit;
        }

        if (!in_array($newRole, ['user', 'admin'])) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid role.']);
            exit;
        }

        $stmt = $pdo->prepare('UPDATE users SET role = ? WHERE id = ?');
        $stmt->execute([$newRole, $id]);
        echo json_encode(['status' => 'success']);
    }

    elseif ($action === 'adjust_coins') {
        $id = (int)($data['id'] ?? 0);
        $amount = (int)($data['amount'] ?? 0);
        
        $stmt = $pdo->prepare('UPDATE users SET coins = coins + ? WHERE id = ?');
        $stmt->execute([$amount, $id]);
        echo json_encode(['status' => 'success']);
    }

    elseif ($action === 'create_tournament') {
        $name = trim($data['name'] ?? '');
        $gameType = $data['game_type'] ?? 'chkoba';
        $maxPlayers = (int)($data['max_players'] ?? 8);
        $startTime = $data['start_time'] ?? '';
        $prize = trim($data['prize'] ?? '');
        $entryFee = (int)($data['entry_fee'] ?? 0);
        $prizeCoins = (int)($data['prize_coins'] ?? 0);

        if (!$name || !$startTime) {
            echo json_encode(['status' => 'error', 'message' => 'Name and start time are required.']);
            exit;
        }

        $stmt = $pdo->prepare('INSERT INTO tournaments (name, game_type, max_players, start_time, entry_fee, prize_coins, prize) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$name, $gameType, $maxPlayers, $startTime, $entryFee, $prizeCoins, $prize]);
        echo json_encode(['status' => 'success', 'id' => $pdo->lastInsertId()]);
    }

    elseif ($action === 'delete_tournament') {
        $id = (int)($data['id'] ?? 0);
        $stmt = $pdo->prepare('DELETE FROM tournaments WHERE id = ?');
        $stmt->execute([$id]);
        echo json_encode(['status' => 'success']);
    }

    else {
        echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
    }
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'DB error: ' . $e->getMessage()]);
}
?>
