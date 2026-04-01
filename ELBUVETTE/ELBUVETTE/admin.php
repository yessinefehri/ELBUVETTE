<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.html');
    exit;
}

$stmt = $pdo->query("SELECT * FROM users ORDER BY created_at DESC");
$users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard – ELBUVETTE</title>
    <link href="https://fonts.googleapis.com/css2?family=IM+Fell+English:ital@0;1&family=Cinzel+Decorative:wght@400;700&display=swap" rel="stylesheet">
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
                <button class="add-player-btn" onclick="toggleAddForm()">+ Add Player</button>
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
                    <button type="submit">Add</button>
                </form>
            </div>

            <table class="players-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr data-id="<?= $user['id'] ?>">
                            <td><?= $user['id'] ?></td>
                            <td><?= htmlspecialchars($user['username']) ?></td>
                            <td><?= htmlspecialchars($user['email']) ?></td>
                            <td><?= htmlspecialchars($user['role']) ?></td>
                            <td class="status-cell">
                                <?php if ($user['is_cheater']): ?>
                                    <span class="badge cheater">Cheater!</span>
                                <?php else: ?>
                                    <span class="badge clean">Clean</span>
                                <?php endif; ?>
                            </td>
                            <td class="actions-cell">
                                <button class="action-btn toggle-btn <?= $user['is_cheater'] ? 'revert' : 'ban' ?>" 
                                        onclick="toggleCheater(<?= $user['id'] ?>, <?= $user['is_cheater'] ? 0 : 1 ?>)">
                                    <?= $user['is_cheater'] ? 'Forgive' : 'Mark Cheater' ?>
                                </button>
                                <?php if ($_SESSION['user_id'] != $user['id']): ?>
                                    <button class="action-btn delete-btn" onclick="deletePlayer(<?= $user['id'] ?>)">Drop</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    </div>

    <script>
        function toggleAddForm() {
            const form = document.getElementById('add-form-container');
            form.style.display = form.style.display === 'none' ? 'block' : 'none';
        }

        async function addPlayer(e) {
            e.preventDefault();
            const username = document.getElementById('add-username').value;
            const email = document.getElementById('add-email').value;
            const password = document.getElementById('add-password').value;
            const role = document.getElementById('add-role').value;

            const res = await fetch('admin_actions.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'add', username, email, password, role })
            });
            const data = await res.json();
            if (data.status === 'success') {
                location.reload();
            } else {
                alert(data.message);
            }
        }

        async function toggleCheater(id, status) {
            const res = await fetch('admin_actions.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'toggle_cheater', id, status })
            });
            const data = await res.json();
            if (data.status === 'success') {
                location.reload();
            } else {
                alert(data.message);
            }
        }

        async function deletePlayer(id) {
            if (!confirm("Are you sure you want to drop this player from the table?")) return;
            const res = await fetch('admin_actions.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'delete', id })
            });
            const data = await res.json();
            if (data.status === 'success') {
                location.reload();
            } else {
                alert(data.message);
            }
        }
    </script>
</body>
</html>
