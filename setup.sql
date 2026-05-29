CREATE DATABASE IF NOT EXISTS elbuvette_db;
USE elbuvette_db;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') DEFAULT 'user',
    is_cheater BOOLEAN DEFAULT FALSE,
    coins INT DEFAULT 100,
    streak INT DEFAULT 0,
    best_streak INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS games (
    id INT AUTO_INCREMENT PRIMARY KEY,
    player_id INT NOT NULL,
    game_type ENUM('chkoba', 'rami', 'belote') NOT NULL,
    player_score INT DEFAULT 0,
    bot_score INT DEFAULT 0,
    won BOOLEAN DEFAULT FALSE,
    played_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (player_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS game_rounds (
    id INT AUTO_INCREMENT PRIMARY KEY,
    game_id INT NOT NULL,
    round_number INT NOT NULL,
    player_round_score INT DEFAULT 0,
    bot_round_score INT DEFAULT 0,
    player_chkobas INT DEFAULT 0,
    bot_chkobas INT DEFAULT 0,
    FOREIGN KEY (game_id) REFERENCES games(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS tournaments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    game_type ENUM('chkoba', 'rami', 'belote', 'mixed') NOT NULL,
    max_players INT DEFAULT 8,
    start_time DATETIME NOT NULL,
    status ENUM('upcoming', 'active', 'finished') DEFAULT 'upcoming',
    entry_fee INT DEFAULT 0,
    prize_coins INT DEFAULT 0,
    prize VARCHAR(100) DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS tournament_players (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tournament_id INT NOT NULL,
    player_id INT NOT NULL,
    registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tournament_id) REFERENCES tournaments(id) ON DELETE CASCADE,
    FOREIGN KEY (player_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_registration (tournament_id, player_id)
);

CREATE TABLE IF NOT EXISTS tournament_matches (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tournament_id INT NOT NULL,
    round_number INT DEFAULT 1,
    player1_id INT NOT NULL,
    player2_id INT NOT NULL,
    player1_score INT DEFAULT 0,
    player2_score INT DEFAULT 0,
    winner_id INT DEFAULT NULL,
    played_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tournament_id) REFERENCES tournaments(id) ON DELETE CASCADE,
    FOREIGN KEY (player1_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (player2_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (winner_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS leaderboard (
    id INT AUTO_INCREMENT PRIMARY KEY,
    player_id INT NOT NULL,
    game_type ENUM('chkoba', 'rami', 'belote') NOT NULL,
    total_points INT DEFAULT 0,
    wins INT DEFAULT 0,
    losses INT DEFAULT 0,
    games_played INT DEFAULT 0,
    FOREIGN KEY (player_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_player_game (player_id, game_type)
);

INSERT IGNORE INTO users (username, email, password, role) VALUES
('admin_master', 'admin@elbuvette.com', '$2y$10$M7vBzeZTrhMmXdDzUI/4A.KOQMsDs6mu44Cj9lhRexjlxPooKjLlO', 'admin');

INSERT IGNORE INTO tournaments (name, game_type, max_players, start_time, status, entry_fee, prize_coins, prize) VALUES
('Grand Chkoba', 'chkoba', 8, DATE_ADD(CURDATE(), INTERVAL 1 DAY) + INTERVAL 14 HOUR, 'upcoming', 50, 300, 'Ghamza Trophy'),
('Grand Chkoba Soir', 'chkoba', 8, DATE_ADD(CURDATE(), INTERVAL 1 DAY) + INTERVAL 20 HOUR, 'upcoming', 100, 700, 'Ghamza Trophy'),
('Rami Open', 'rami', 16, DATE_ADD(CURDATE(), INTERVAL 2 DAY) + INTERVAL 17 HOUR, 'upcoming', 20, 250, 'Pizza Bnina'),
('Belote Cup', 'belote', 8, DATE_ADD(CURDATE(), INTERVAL 3 DAY) + INTERVAL 20 HOUR, 'upcoming', 50, 400, 'Kallel Trophy'),
('EL-Buvette Classic', 'mixed', 16, DATE_ADD(CURDATE(), INTERVAL 7 DAY) + INTERVAL 18 HOUR, 'upcoming', 200, 2000, 'ElBuvette Trophy');