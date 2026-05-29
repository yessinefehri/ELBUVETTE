-- Dummy Data for EL-BUVETTE Database
-- All users have the password: password
-- The hash used is standard bcrypt for 'password'

-- 1. Insert 15 Tunisian Users
INSERT IGNORE INTO users (username, email, password, role, is_cheater, coins, streak, best_streak) VALUES
('Mehdi_TN', 'mehdi@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', FALSE, 250, 2, 5),
('Aziz_Boss', 'aziz@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', FALSE, 1200, 5, 8),
('Mariem_99', 'mariem@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', FALSE, 450, 0, 3),
('Youssef_Pro', 'youssef@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', FALSE, 100, 1, 4),
('Fatma_Cards', 'fatma@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', FALSE, 800, 3, 6),
('Rayen_Sniper', 'rayen@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', FALSE, 50, 0, 2),
('Sarah_Win', 'sarah@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', FALSE, 3400, 10, 15),
('Amin_Gamer', 'amin@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', TRUE, 0, 0, 0),
('Hiba_Queen', 'hiba@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', FALSE, 600, 1, 4),
('Omar_Kh', 'omar@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', FALSE, 150, 0, 3),
('Salma_Star', 'salma@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', FALSE, 920, 4, 7),
('Yassine_V', 'yassine@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', FALSE, 300, 2, 5),
('Farah_TN', 'farah@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', FALSE, 780, 0, 8),
('Karim_King', 'karim@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', FALSE, 2100, 6, 12),
('Malek_Ace', 'malek@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', FALSE, 400, 1, 3);

-- 2. Insert 3 Past Finished Tournaments
INSERT IGNORE INTO tournaments (name, game_type, max_players, start_time, status, entry_fee, prize_coins, prize) VALUES
('Chkoba Summer Cup', 'chkoba', 8, DATE_SUB(CURDATE(), INTERVAL 10 DAY), 'finished', 100, 800, 'Gold Medal'),
('Rami Masters', 'rami', 16, DATE_SUB(CURDATE(), INTERVAL 5 DAY), 'finished', 50, 500, 'Silver Trophy'),
('Belote Night', 'belote', 8, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'finished', 20, 150, 'Bronze Cup');

-- 3. Insert Participants
INSERT INTO tournament_players (tournament_id, player_id) 
SELECT t.id, u.id FROM tournaments t, users u 
WHERE t.name = 'Grand Chkoba' AND u.username IN ('Mehdi_TN', 'Aziz_Boss', 'Fatma_Cards', 'Youssef_Pro')
ON DUPLICATE KEY UPDATE tournament_id=tournament_id;

INSERT INTO tournament_players (tournament_id, player_id) 
SELECT t.id, u.id FROM tournaments t, users u 
WHERE t.name = 'Rami Open' AND u.username IN ('Sarah_Win', 'Karim_King', 'Salma_Star')
ON DUPLICATE KEY UPDATE tournament_id=tournament_id;

-- Participants for a finished tournament
INSERT INTO tournament_players (tournament_id, player_id) 
SELECT t.id, u.id FROM tournaments t, users u 
WHERE t.name = 'Chkoba Summer Cup' AND u.username IN ('Mehdi_TN', 'Aziz_Boss', 'Sarah_Win', 'Karim_King')
ON DUPLICATE KEY UPDATE tournament_id=tournament_id;

-- 4. Insert some recent games
INSERT INTO games (player_id, game_type, player_score, bot_score, won, played_at) SELECT id, 'chkoba', 21, 15, TRUE, DATE_SUB(NOW(), INTERVAL 1 DAY) FROM users WHERE username = 'Aziz_Boss';
INSERT INTO games (player_id, game_type, player_score, bot_score, won, played_at) SELECT id, 'chkoba', 14, 21, FALSE, DATE_SUB(NOW(), INTERVAL 1 DAY) FROM users WHERE username = 'Mehdi_TN';
INSERT INTO games (player_id, game_type, player_score, bot_score, won, played_at) SELECT id, 'chkoba', 25, 12, TRUE, DATE_SUB(NOW(), INTERVAL 2 HOUR) FROM users WHERE username = 'Sarah_Win';
INSERT INTO games (player_id, game_type, player_score, bot_score, won, played_at) SELECT id, 'chkoba', 18, 22, FALSE, DATE_SUB(NOW(), INTERVAL 2 HOUR) FROM users WHERE username = 'Mariem_99';
INSERT INTO games (player_id, game_type, player_score, bot_score, won, played_at) SELECT id, 'chkoba', 22, 19, TRUE, DATE_SUB(NOW(), INTERVAL 5 HOUR) FROM users WHERE username = 'Karim_King';
INSERT INTO games (player_id, game_type, player_score, bot_score, won, played_at) SELECT id, 'chkoba', 10, 21, FALSE, DATE_SUB(NOW(), INTERVAL 5 HOUR) FROM users WHERE username = 'Rayen_Sniper';
INSERT INTO games (player_id, game_type, player_score, bot_score, won, played_at) SELECT id, 'rami', 150, 90, TRUE, DATE_SUB(NOW(), INTERVAL 12 HOUR) FROM users WHERE username = 'Fatma_Cards';
INSERT INTO games (player_id, game_type, player_score, bot_score, won, played_at) SELECT id, 'rami', 80, 110, FALSE, DATE_SUB(NOW(), INTERVAL 12 HOUR) FROM users WHERE username = 'Youssef_Pro';

-- 5. Insert game rounds for the first game (Aziz_Boss)
SET @last_game_id = (SELECT id FROM games WHERE player_score=21 AND bot_score=15 LIMIT 1);
INSERT INTO game_rounds (game_id, round_number, player_round_score, bot_round_score, player_chkobas, bot_chkobas) VALUES
(@last_game_id, 1, 8, 3, 1, 0),
(@last_game_id, 2, 7, 5, 0, 1),
(@last_game_id, 3, 6, 7, 1, 0);

-- 6. Insert tournament matches for Chkoba Summer Cup
SET @tourn_id = (SELECT id FROM tournaments WHERE name = 'Chkoba Summer Cup' LIMIT 1);
SET @u1 = (SELECT id FROM users WHERE username = 'Aziz_Boss' LIMIT 1);
SET @u2 = (SELECT id FROM users WHERE username = 'Mehdi_TN' LIMIT 1);
SET @u3 = (SELECT id FROM users WHERE username = 'Sarah_Win' LIMIT 1);
SET @u4 = (SELECT id FROM users WHERE username = 'Karim_King' LIMIT 1);

-- Semifinals
INSERT INTO tournament_matches (tournament_id, round_number, player1_id, player2_id, player1_score, player2_score, winner_id) VALUES
(@tourn_id, 1, @u1, @u2, 21, 15, @u1),
(@tourn_id, 1, @u3, @u4, 19, 21, @u4);

-- Final
INSERT INTO tournament_matches (tournament_id, round_number, player1_id, player2_id, player1_score, player2_score, winner_id) VALUES
(@tourn_id, 2, @u1, @u4, 21, 20, @u1);

-- 7. Insert leaderboard data
INSERT IGNORE INTO leaderboard (player_id, game_type, total_points, wins, losses, games_played) VALUES
(@u1, 'chkoba', 450, 12, 3, 15),
(@u2, 'chkoba', 210, 5, 10, 15),
(@u3, 'chkoba', 890, 25, 8, 33),
(@u4, 'chkoba', 600, 18, 12, 30),
((SELECT id FROM users WHERE username = 'Fatma_Cards' LIMIT 1), 'rami', 320, 8, 4, 12);
