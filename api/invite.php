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

try {
    if ($action === 'send') {
        $data = json_decode(file_get_contents('php://input'), true);
        $username = $data['username'] ?? '';

        if (empty($username)) {
            echo json_encode(["success" => false, "error" => "Username required"]);
            exit;
        }

        // Find receiver
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $receiver = $stmt->fetch();

        if (!$receiver) {
            echo json_encode(["success" => false, "error" => "User not found"]);
            exit;
        }

        if ($receiver['id'] == $user_id) {
            echo json_encode(["success" => false, "error" => "Cannot invite yourself"]);
            exit;
        }

        // Check if there is already a pending invitation between these two
        $stmt = $pdo->prepare("SELECT id FROM game_invitations WHERE sender_id = ? AND receiver_id = ? AND status = 'pending'");
        $stmt->execute([$user_id, $receiver['id']]);
        if ($stmt->fetch()) {
            echo json_encode(["success" => false, "error" => "Invitation already sent"]);
            exit;
        }

        $stmt = $pdo->prepare("INSERT INTO game_invitations (sender_id, receiver_id) VALUES (?, ?)");
        $stmt->execute([$user_id, $receiver['id']]);
        $invite_id = $pdo->lastInsertId();

        echo json_encode(["success" => true, "invite_id" => $invite_id]);
    }
    elseif ($action === 'check') {
        // Poll for pending invites
        $stmt = $pdo->prepare("
            SELECT gi.id, gi.sender_id, u.username as sender_name 
            FROM game_invitations gi
            JOIN users u ON gi.sender_id = u.id
            WHERE gi.receiver_id = ? AND gi.status = 'pending'
        ");
        $stmt->execute([$user_id]);
        $invites = $stmt->fetchAll();

        echo json_encode(["success" => true, "invites" => $invites]);
    }
    elseif ($action === 'respond') {
        $data = json_decode(file_get_contents('php://input'), true);
        $invite_id = $data['invite_id'] ?? null;
        $status = $data['status'] ?? ''; // 'accepted' or 'declined'

        if (!$invite_id || !in_array($status, ['accepted', 'declined'])) {
            echo json_encode(["success" => false, "error" => "Invalid parameters"]);
            exit;
        }

        // Verify the invite belongs to the receiver
        $stmt = $pdo->prepare("SELECT sender_id FROM game_invitations WHERE id = ? AND receiver_id = ? AND status = 'pending'");
        $stmt->execute([$invite_id, $user_id]);
        $invite = $stmt->fetch();

        if (!$invite) {
            echo json_encode(["success" => false, "error" => "Invitation not found or already processed"]);
            exit;
        }

        $stmt = $pdo->prepare("UPDATE game_invitations SET status = ? WHERE id = ?");
        $stmt->execute([$status, $invite_id]);

        $match_id = null;
        if ($status === 'accepted') {
            // Create the match
            $stmt = $pdo->prepare("INSERT INTO online_matches (player1_id, player2_id) VALUES (?, ?)");
            $stmt->execute([$invite['sender_id'], $user_id]);
            $match_id = $pdo->lastInsertId();
        }

        echo json_encode(["success" => true, "match_id" => $match_id]);
    }
    elseif ($action === 'status') {
        // Sender checks if invite was accepted
        $invite_id = $_GET['invite_id'] ?? null;
        if (!$invite_id) {
            echo json_encode(["success" => false, "error" => "Invite ID required"]);
            exit;
        }

        $stmt = $pdo->prepare("SELECT status, receiver_id FROM game_invitations WHERE id = ? AND sender_id = ?");
        $stmt->execute([$invite_id, $user_id]);
        $invite = $stmt->fetch();

        if (!$invite) {
            echo json_encode(["success" => false, "error" => "Invite not found"]);
            exit;
        }

        $match_id = null;
        if ($invite['status'] === 'accepted') {
            // Find the match
            $stmt = $pdo->prepare("SELECT id FROM online_matches WHERE player1_id = ? AND player2_id = ? ORDER BY id DESC LIMIT 1");
            $stmt->execute([$user_id, $invite['receiver_id']]);
            $match = $stmt->fetch();
            if ($match) {
                $match_id = $match['id'];
            }
        }

        echo json_encode(["success" => true, "status" => $invite['status'], "match_id" => $match_id]);
    }
    else {
        echo json_encode(["success" => false, "error" => "Invalid action"]);
    }
} catch (PDOException $e) {
    echo json_encode(["success" => false, "error" => $e->getMessage()]);
}
?>
