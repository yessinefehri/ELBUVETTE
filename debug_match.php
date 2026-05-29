<?php
// Debug: dump online match state
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
require_once 'db.php';

$stmt = $pdo->query("SELECT id, status, current_turn, LENGTH(game_state) as state_size, game_state FROM online_matches ORDER BY id DESC LIMIT 3");
$rows = $stmt->fetchAll();

foreach ($rows as $row) {
    echo "=== Match #{$row['id']} (status={$row['status']}, turn={$row['current_turn']}, state_bytes={$row['state_size']}) ===\n";
    if ($row['game_state']) {
        $state = json_decode($row['game_state'], true);
        echo "  onTable count: " . count($state['onTable'] ?? []) . "\n";
        echo "  pile count: " . count($state['pile'] ?? []) . "\n";
        echo "  p1Hand count: " . count($state['player1Hand'] ?? []) . "\n";
        echo "  p2Hand count: " . count($state['player2Hand'] ?? []) . "\n";
        echo "  onTable IDs: " . json_encode(array_map(fn($c) => $c['id'] ?? '?', $state['onTable'] ?? [])) . "\n";
    }
    echo "\n";
}
?>
