# ELBUVETTE

ELBUVETTE is a web-based card game platform centered around classic Tunisian and French-style games. It combines a polished front-end experience with PHP and MySQL back-end services for authentication, player stats, tournaments, invitations, and score tracking.

## What the app does

- Lets players access game experiences for **Chkoba**, **Rami**, and **Belote**
- Supports a **tournament hub** with live listings, registration, and detail pages
- Tracks **player scores**, **coins/wallet balance**, **streaks**, and **best streaks**
- Includes a **profile panel** where users can customize their username and avatar locally
- Provides an **invite system** for challenging another player to Chkoba multiplayer
- Includes an **admin-friendly tournament API** for creating, listing, and deleting tournaments
- Ships with SQL scripts to create the database schema and seed initial data

## Main pages

- `index.html` — main landing page, game selection, profile panel, badges, and stats
- `home.html` — alternate/home entry point
- `tournaments.html` — tournament list fetched from the API
- `tournament-detail.html` — tournament details page
- `leaderboard.html` — leaderboard view
- `about.html` — founders/team page
- `login.html` / `signup.html` — authentication screens
- `admin.php` — admin area

## Core gameplay and features

### Game hub
The landing page links players into the different card games and tournament flows. `index.html` also includes a Belote bot game launcher using the `belote` browser package.

### Player profile
Users can open a profile panel to:

- change their displayed username
- upload a local avatar image
- view their wallet balance
- view per-game score progress
- view streak and achievement information

### Tournaments
Tournament data is loaded from `tournament_api.php` and displayed in `tournaments.html`. The API supports:

- `list` — list all tournaments
- `get_one` — fetch a single tournament with players and matches
- `register` — join a tournament
- `unregister` — leave a tournament before it starts
- `create` — admin-only tournament creation
- `delete` — admin-only tournament deletion

### Invites
The invite system lets a player send an invite by username and poll for acceptance. If accepted, the user is redirected into multiplayer Chkoba.

## Backend and data model

The app uses `db.php` to connect to MySQL and switches between local and hosted credentials based on the request environment.

The database is created from `setup.sql`, which defines:

- `users`
- `games`
- `game_rounds`
- `tournaments`
- `tournament_players`
- `tournament_matches`
- `leaderboard`

The seed data also creates sample tournaments such as:

- Grand Chkoba
- Grand Chkoba Soir
- Rami Open
- Belote Cup
- EL-Buvette Classic

## API endpoints used by the UI

- `login.php` — email/password login with session creation and role-based redirect
- `signup.php` — user registration
- `logout.php` — session logout
- `get_player_stats.php` — player profile, leaderboard scores, and recent games
- `get_streak.php` — current streak and best streak
- `save_game.php` — game result persistence
- `tournament_api.php` — tournament management
- `api/invite.php` — invitation workflow

## Setup

### Requirements

- PHP 8+ or compatible PHP runtime
- MySQL / MariaDB
- A web server such as Apache, XAMPP, WAMP, MAMP, or a PHP-capable host

### Local installation

1. Clone the repository.
2. Create the database and tables by importing `setup.sql` into MySQL.
3. Update `db.php` with your local database credentials if needed.
4. Make sure the project is served through PHP, not just opened as static files.
5. Open `index.html` in the browser through your server.

### Notes on database configuration

`db.php` currently contains environment-specific connection values for local and hosted deployment. Replace the hosted password with your own real credentials before deploying.

## File structure overview

- `Chkoba/` — Chkoba game pages
- `Tournois/` — tournament pages
- `Images/` — image assets
- `api/` — backend API endpoints such as invitations
- `src/` and `templates/` — supporting project files
- `documentation/` — extra documentation

## Tech stack

- HTML, CSS, JavaScript
- PHP
- MySQL
- Local storage for profile customization
- Fetch-based client/server communication

## Team

Built by Ayari, Chaibi, Somai, Benaziza, and Fehri.
