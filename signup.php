<?php
header('Content-Type: application/json');
require_once 'db.php';

$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    echo json_encode(['status' => 'error', 'message' => 'No data provided.']);
    exit;
}

$username = trim($data['username'] ?? '');
$email = trim($data['email'] ?? '');
$password = $data['password'] ?? '';
$confirm = $data['confirm_password'] ?? '';

if (empty($username) || empty($email) || empty($password)) {
    echo json_encode(['status' => 'error', 'message' => 'All fields are required.']);
    exit;
}

if ($password !== $confirm) {
    echo json_encode(['status' => 'error', 'message' => 'Passwords do not match.']);
    exit;
}

try {
    // Check if username or email already exists
    $stmt = $pdo->prepare('SELECT id, username, email FROM users WHERE username = ? OR email = ?');
    $stmt->execute([$username, $email]);
    $existing = $stmt->fetch();

    if ($existing) {
        if ($existing['username'] === $username) {
            echo json_encode(['status' => 'error', 'message' => 'Username already taken.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Email already registered.']);
        }
        exit;
    }

    // Hash password
    $hashed = password_hash($password, PASSWORD_DEFAULT);

    // Insert user
    $stmt = $pdo->prepare('INSERT INTO users (username, email, password) VALUES (?, ?, ?)');
    if ($stmt->execute([$username, $email, $hashed])) {
        echo json_encode(['status' => 'success', 'message' => 'Account created successfully! You can now log in.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to create account.']);
    }
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
