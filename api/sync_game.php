<?php
session_start();
require_once '../db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["success" => false, "error" => "Not logged in"]);
    exit;
}

$user_id = $_SESSION['user_id'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';
$match_id = $_GET['match_id'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    if (isset($data['action'])) {
        $action = $data['action'];
    }
    if (isset($data['match_id'])) {
        $match_id = $data['match_id'];
    }
}

if (!$match_id) {
    echo json_encode(["success" => false, "error" => "Match ID required"]);
    exit;
}

try {
    // Verify user is in this match
    $stmt = $pdo->prepare("SELECT * FROM online_matches WHERE id = ? AND (player1_id = ? OR player2_id = ?)");
    $stmt->execute([$match_id, $user_id, $user_id]);
    $match = $stmt->fetch();

    if (!$match) {
        echo json_encode(["success" => false, "error" => "Match not found or access denied"]);
        exit;
    }

    $is_player1 = ($match['player1_id'] == $user_id);
    $my_turn_number = $is_player1 ? 1 : 2;

    if ($action === 'get') {
        echo json_encode([
            "success" => true,
            "status" => $match['status'],
            "game_state" => $match['game_state'] ? json_decode($match['game_state'], true) : null,
            "current_turn" => $match['current_turn'],
            "is_my_turn" => ($match['current_turn'] == $my_turn_number),
            "is_host" => $is_player1
        ]);
    }
    elseif ($action === 'update') {
        if ($match['status'] === 'waiting') {
            // During waiting, only the host (player1) can set initial state
            if (!$is_player1) {
                echo json_encode(["success" => false, "error" => "Only host can initialize"]);
                exit;
            }
        } elseif ($match['current_turn'] != $my_turn_number) {
            echo json_encode(["success" => false, "error" => "Not your turn"]);
            exit;
        }

        $new_state = $data['game_state'] ?? null;
        $next_turn = $data['next_turn'] ?? ($my_turn_number == 1 ? 2 : 1);
        $status = $data['status'] ?? $match['status'];

        if ($new_state) {
            $stmt = $pdo->prepare("UPDATE online_matches SET game_state = ?, current_turn = ?, status = ? WHERE id = ?");
            $stmt->execute([json_encode($new_state), $next_turn, $status, $match_id]);
        }

        echo json_encode(["success" => true]);
    }
    else {
        echo json_encode(["success" => false, "error" => "Invalid action"]);
    }
} catch (PDOException $e) {
    echo json_encode(["success" => false, "error" => $e->getMessage()]);
}
?>
