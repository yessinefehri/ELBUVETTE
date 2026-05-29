<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.html');
    exit;
}

$stmt = $pdo->query("SELECT * FROM users ORDER BY created_at DESC");
$users = $stmt->fetchAll();

$stmt = $pdo->query("SELECT t.*, (SELECT COUNT(*) FROM tournament_players tp WHERE tp.tournament_id = t.id) as player_count FROM tournaments t ORDER BY start_time DESC");
$tournaments = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard – ELBUVETTE</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=IM+Fell+English:ital@0;1&family=Cinzel+Decorative:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="admin.css">
</head>
<body>
    <div class="admin-container">
        <header class="admin-header">
            <div>
                <h1>Admin Dashboard</h1>
                <p>Manage the players at the table</p>
            </div>
            <a href="logout.php" class="logout-btn">Leave Table</a>
        </header>

        <section class="admin-section">
            <div class="section-header">
                <h2>Player Roster</h2>
                <button class="btn" onclick="toggleAddForm()" style="padding: 8px 16px; font-size: 0.7rem;"><span>+ Add Player</span></button>
            </div>

            <div class="add-form-container" id="add-form-container" style="display: none;">
                <form id="add-player-form" onsubmit="addPlayer(event)">
                    <input type="text" id="add-username" placeholder="Username" required>
                    <input type="email" id="add-email" placeholder="Email" required>
                    <input type="password" id="add-password" placeholder="Password" required>
                    <select id="add-role">
                        <option value="user">User</option>
                        <option value="admin">Admin</option>
                    </select>
                    <button class="btn" type="submit" style="padding: 10px 20px;"><span>Add</span></button>
                </form>
            </div>

            <table class="players-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>a3wed w9id 🪙</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr data-id="<?= $user['id'] ?>">
                            <td><?= $user['id'] ?></td>
                            <td>
                                <span class="player-link" onclick="showPlayerStats(<?= $user['id'] ?>)">
                                    <?= htmlspecialchars($user['username']) ?>
                                </span>
                            </td>
                            <td><?= htmlspecialchars($user['email']) ?></td>
                            <td>
                                <select class="role-select" onchange="changeRole(<?= $user['id'] ?>, this.value)" <?= $_SESSION['user_id'] == $user['id'] ? 'disabled' : '' ?>>
                                    <option value="user" <?= $user['role'] === 'user' ? 'selected' : '' ?>>User</option>
                                    <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                                </select>
                            </td>
                            <td>
                                <strong><?= $user['coins'] ?? 0 ?></strong>
                                <button class="action-btn btn-gold" onclick="adjustCoins(<?= $user['id'] ?>, 100)">+100</button>
                                <button class="action-btn btn-red" onclick="adjustCoins(<?= $user['id'] ?>, -100)">-100</button>
                            </td>
                            <td class="status-cell">
                                <?php if ($user['is_cheater']): ?>
                                    <span class="badge cheater">Cheater!</span>
                                <?php else: ?>
                                    <span class="badge clean">Clean</span>
                                <?php endif; ?>
                            </td>
                            <td class="actions-cell" style="white-space: nowrap;">
                                <button class="action-btn <?= $user['is_cheater'] ? 'btn-green' : 'btn-red' ?>"
                                        onclick="toggleCheater(<?= $user['id'] ?>, <?= $user['is_cheater'] ? 0 : 1 ?>)">
                                    <?= $user['is_cheater'] ? 'Forgive' : 'Mark Cheater' ?>
                                </button>
                                <button class="action-btn btn-gold" onclick="showPlayerStats(<?= $user['id'] ?>)">Stats</button>
                                <?php if ($_SESSION['user_id'] != $user['id']): ?>
                                    <button class="action-btn btn-red" onclick="deletePlayer(<?= $user['id'] ?>)">Drop</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>

        <section class="admin-section">
            <div class="section-header">
                <h2>Tournaments</h2>
                <button class="btn" onclick="toggleTournamentForm()" style="padding: 8px 16px; font-size: 0.7rem;"><span>+ Create Tournament</span></button>
            </div>

            <div class="add-form-container" id="tournament-form-container" style="display: none;">
                <form id="tournament-form" onsubmit="createTournament(event)">
                    <input type="text" id="t-name" placeholder="Tournament Name" required>
                    <select id="t-game-type">
                        <option value="chkoba">Chkoba</option>
                        <option value="rami">Rami</option>
                        <option value="belote">Belote</option>
                        <option value="mixed">Mixed</option>
                    </select>
                    <input type="number" id="t-max-players" placeholder="Max Players" value="8" min="2" max="64">
                    <input type="datetime-local" id="t-start-time" required>
                    <input type="number" id="t-entry-fee" placeholder="Entry Fee (a3wed w9id)" value="0">
                    <input type="number" id="t-prize-coins" placeholder="Prize Coins (a3wed w9id)" value="0">
                    <input type="text" id="t-prize" placeholder="Prize Text (optional)">
                    <button class="btn" type="submit" style="padding: 10px 20px;"><span>Create</span></button>
                </form>
            </div>

            <table class="players-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Game</th>
                        <th>Players</th>
                        <th>Fee / Prize 🪙</th>
                        <th>Start</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tournaments as $t): ?>
                        <tr>
                            <td><?= $t['id'] ?></td>
                            <td><?= htmlspecialchars($t['name']) ?></td>
                            <td><?= htmlspecialchars($t['game_type']) ?></td>
                            <td><?= $t['player_count'] ?>/<?= $t['max_players'] ?></td>
                            <td><?= $t['entry_fee'] ?> / <?= $t['prize_coins'] ?></td>
                            <td><?= $t['start_time'] ?></td>
                            <td>
                                <span class="badge <?= $t['status'] === 'upcoming' ? 'clean' : ($t['status'] === 'active' ? 'cheater' : '') ?>">
                                    <?= $t['status'] ?>
                                </span>
                            </td>
                            <td>
                                <button class="action-btn btn-red" onclick="deleteTournament(<?= $t['id'] ?>)">Delete</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    </div>

    <div class="modal-overlay" id="stats-modal" style="display:none;" onclick="closeStatsModal(event)">
        <div class="modal-box" onclick="event.stopPropagation()">
            <button class="modal-close" onclick="document.getElementById('stats-modal').style.display='none'">✕</button>
            <div id="stats-content">Loading...</div>
        </div>
    </div>

    <script>
        function toggleAddForm() {
            const form = document.getElementById('add-form-container');
            form.style.display = form.style.display === 'none' ? 'block' : 'none';
        }

        function toggleTournamentForm() {
            const form = document.getElementById('tournament-form-container');
            form.style.display = form.style.display === 'none' ? 'block' : 'none';
        }

        async function addPlayer(e) {
            e.preventDefault();
            const res = await fetch('admin_actions.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'add',
                    username: document.getElementById('add-username').value,
                    email: document.getElementById('add-email').value,
                    password: document.getElementById('add-password').value,
                    role: document.getElementById('add-role').value
                })
            });
            const data = await res.json();
            if (data.status === 'success') location.reload();
            else alert(data.message);
        }

        async function changeRole(id, newRole) {
            const res = await fetch('admin_actions.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'change_role', id: id, new_role: newRole })
            });
            const data = await res.json();
            if (data.status === 'success') location.reload();
            else alert(data.message);
        }

        async function toggleCheater(id, status) {
            const res = await fetch('admin_actions.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'toggle_cheater', id, status })
            });
            const data = await res.json();
            if (data.status === 'success') location.reload();
            else alert(data.message);
        }

        async function adjustCoins(id, amount) {
            const res = await fetch('admin_actions.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'adjust_coins', id, amount })
            });
            const data = await res.json();
            if (data.status === 'success') location.reload();
            else alert(data.message);
        }

        async function deletePlayer(id) {
            if (!confirm("Are you sure you want to drop this player from the table?")) return;
            const res = await fetch('admin_actions.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'delete', id })
            });
            const data = await res.json();
            if (data.status === 'success') location.reload();
            else alert(data.message);
        }

        async function createTournament(e) {
            e.preventDefault();
            const res = await fetch('admin_actions.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'create_tournament',
                    name: document.getElementById('t-name').value,
                    game_type: document.getElementById('t-game-type').value,
                    max_players: document.getElementById('t-max-players').value,
                    start_time: document.getElementById('t-start-time').value,
                    entry_fee: document.getElementById('t-entry-fee').value,
                    prize_coins: document.getElementById('t-prize-coins').value,
                    prize: document.getElementById('t-prize').value
                })
            });
            const data = await res.json();
            if (data.status === 'success') location.reload();
            else alert(data.message);
        }

        async function deleteTournament(id) {
            if (!confirm("Delete this tournament?")) return;
            const res = await fetch('admin_actions.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'delete_tournament', id })
            });
            const data = await res.json();
            if (data.status === 'success') location.reload();
            else alert(data.message);
        }

        async function showPlayerStats(playerId) {
            const modal = document.getElementById('stats-modal');
            const content = document.getElementById('stats-content');
            modal.style.display = 'flex';
            content.innerHTML = '<p style="text-align:center;opacity:.6;">Loading stats...</p>';

            const res = await fetch('get_player_stats.php?player_id=' + playerId);
            const data = await res.json();

            if (data.status !== 'success') {
                content.innerHTML = '<p>Error loading stats</p>';
                return;
            }

            const p = data.player;
            const s = data.scores;

            let gamesHtml = '';
            if (data.recent_games.length > 0) {
                gamesHtml = '<table class="stats-table"><thead><tr><th>Game</th><th>Score</th><th>Result</th><th>Date</th></tr></thead><tbody>';
                data.recent_games.forEach(g => {
                    const result = g.won ? '<span class="badge clean">Win</span>' : '<span class="badge cheater">Loss</span>';
                    const date = new Date(g.played_at).toLocaleDateString();
                    gamesHtml += '<tr><td>' + g.game_type + '</td><td>' + g.player_score + ' - ' + g.bot_score + '</td><td>' + result + '</td><td>' + date + '</td></tr>';
                });
                gamesHtml += '</tbody></table>';
            } else {
                gamesHtml = '<p style="opacity:.5;font-style:italic;">No games played yet</p>';
            }

            let scoresHtml = '';
            ['chkoba', 'rami', 'belote'].forEach(game => {
                const gs = s[game] || { total_points: 0, wins: 0, losses: 0, games_played: 0 };
                scoresHtml += '<div class="stat-card"><div class="stat-game">' + game + '</div><div class="stat-points">' + gs.total_points + ' pts</div><div class="stat-detail">' + gs.wins + 'W / ' + gs.losses + 'L / ' + gs.games_played + ' played</div></div>';
            });

            content.innerHTML =
                '<div class="stats-header">' +
                    '<h2>' + p.username + '</h2>' +
                    '<div class="stats-meta">' +
                        '<span>Role: <strong>' + p.role + '</strong></span>' +
                        '<span>Streak: <strong>' + p.streak + '</strong> (Best: ' + p.best_streak + ')</span>' +
                        '<span>Total Games: <strong>' + data.total_games + '</strong></span>' +
                        '<span>Total Wins: <strong>' + data.total_wins + '</strong></span>' +
                        '<span>Tournaments: <strong>' + data.tournament_count + '</strong></span>' +
                        '<span>Joined: ' + new Date(p.created_at).toLocaleDateString() + '</span>' +
                    '</div>' +
                '</div>' +
                '<h3>Scores by Game</h3>' +
                '<div class="stat-cards-row">' + scoresHtml + '</div>' +
                '<h3>Recent Games</h3>' +
                gamesHtml;
        }

        function closeStatsModal(e) {
            if (e.target === document.getElementById('stats-modal')) {
                document.getElementById('stats-modal').style.display = 'none';
            }
        }
    </script>
</body>
</html>
