# ELBUVETTE

ELBUVETTE is a web-based card game platform for playing and managing classic Tunisian and French-style card games such as Chkoba, Rami, and Belote.

The project includes a polished front-end experience, player profiles, tournament pages, score tracking, streak tracking, and basic account/session flows backed by PHP and SQL.

## Features

- Game hub with access to multiple card games
- Tournament listings and tournament detail pages
- Leaderboard and player statistics
- User login, signup, and logout flows
- Profile panel with avatar and username customization
- Wallet/coin balance display
- Streak tracking and achievement badges
- Invite system for challenging other players
- Database setup scripts and sample data

## Project Structure

- `index.html` — main landing page and game selection hub
- `about.html` — team / founders page
- `tournaments.html` — tournament listing page
- `leaderboard.html` — leaderboard page
- `login.html`, `signup.html` — authentication pages
- `*.php` files — backend endpoints for auth, stats, tournaments, and game saving
- `styles.css`, `login.css`, `admin.css` — styling
- `invite_system.js`, `login.js`, `signup.js` — client-side interactions
- `setup.sql`, `dummy_data.sql`, `update_multiplayer.sql` — database schema and seed scripts
- `Chkoba/`, `Tournois/`, `src/`, `templates/`, `documentation/`, `Images/` — app assets and supporting content

## Getting Started

1. Clone the repository.
2. Import the SQL schema using `setup.sql`.
3. Load any seed/demo data from `dummy_data.sql` if needed.
4. Configure your PHP/database connection in `db.php`.
5. Run the project on a PHP-enabled web server.
6. Open `index.html` or `home.html` in your browser, depending on the entry point you use.

## Notes

- Some features rely on authenticated sessions.
- Player stats and streaks are fetched from PHP endpoints like `get_player_stats.php` and `get_streak.php`.
- Tournament data is loaded through `tournament_api.php`.

## Team

Created by Ayari, Chaibi, Somai, Benaziza, and Fehri.
