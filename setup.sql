-- Create the database if it doesn't exist
CREATE DATABASE IF NOT EXISTS elbuvette_db;
USE elbuvette_db;

-- Create the users table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') DEFAULT 'user',
    is_cheater BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert a default admin for testing (password is 'admin123')
INSERT IGNORE INTO users (username, email, password, role) VALUES 
('admin_master', 'admin@elbuvette.com', '$2y$10$wE9K2jO7C.R/q7xW0lU2P.WJZyFq/P6M/3R6oQ3J2N/V5Q/9A6N7O', 'admin');


ALTER TABLE users
ADD COLUMN streak INT DEFAULT 0,
ADD COLUMN best_streak INT DEFAULT 0;