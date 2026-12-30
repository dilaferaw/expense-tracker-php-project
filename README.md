# BirrTrack — Expense Tracker (PHP + MySQL)

A small personal expense tracker for Ethiopian Birr (ETB). One front controller, MySQL over PDO, no framework, no build step.

## What it does

- Email + password login with a 6-digit email code (2FA on every login)
- Holdings (bank, mobile money, cash) with live balances
- Income, expense and transfer transactions
- Categories for income and expenses
- Reports with date, holding and category filters
- Profile page (name and password)

## Requirements (WAMP default)

- Apache 2.4 with `rewrite_module` enabled (WAMP default)
- PHP 8.1+ with `pdo_mysql` (WAMP default)
- MySQL (WAMP default: user `root`, empty password, port 3306)

## Setup on WAMP (Windows)

1. Start WAMP. Check that the tray icon is green.
2. Clone or copy this project into `C:\wamp64\www\expense-tracker-php-project`.
   ```bat
   cd C:\wamp64\www
   git clone https://github.com/dilaferaw/expense-tracker-php-project.git
   ```
3. Open Command Prompt and run the setup script with WAMP's PHP. First see your PHP folder:
   ```bat
   dir C:\wamp64\bin\php
   ```
   Then run (change `php8.x.x` to your folder):
   ```bat
   C:\wamp64\bin\php\php8.x.x\php.exe C:\wamp64\www\expense-tracker-php-project\scripts\setup.php
   ```
   The script creates the `expense_tracker` database, all tables, the demo user and sample data. It is safe to run again.
4. Open http://localhost/expense-tracker-php-project/
5. Sign in with:
   - Email: `demo@example.com`
   - Password: `demo1234`
   - On the code page, read the 6-digit code shown there (see below) and enter it.

If your MySQL user or password is not `root` / empty, copy `src/config.local.php.example` to `src/config.local.php` and edit it.

## Email / verification code

By default no mail server is set. BirrTrack then writes the code to `storage/dev-otp.log` and also shows it on the verification page so you can sign in. To send real email, run `composer install` in the project folder and set the `mail` values in `src/config.local.php`.

## If clean URLs give 404

Enable `rewrite_module`: WAMP tray icon → Apache → Apache modules → `rewrite_module`. The app falls back to `index.php/...` links when the module is off.

## Layout

- `index.php` — route table / front controller
- `src/` — bootstrap, config, Mailer, controllers
- `templates/` — PHP view templates
- `assets/` — app CSS and Alpine.js components (custom select + calendar)
- `database/schema.sql` — tables
- `scripts/setup.php` — creates the database and demo data
- `storage/` — logs (dev OTP log)

## Security notes

- Passwords and OTP codes are stored with bcrypt.
- OTP: 10 minute expiry, 5 attempts, single use, 60 second resend cooldown.
- Login lock: 5 failed attempts in 15 minutes locks the account for 15 minutes.
- CSRF token on every POST; prepared statements everywhere; output escaped with `e()`.
- Web access to `src/`, `templates/`, `scripts/`, `storage/`, `database/` is blocked (403).
