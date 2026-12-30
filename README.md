# BirrTrack — Expense Tracker (PHP + MySQL)

A small personal expense tracker for Ethiopian Birr (ETB). One front controller, MySQL over PDO, no framework, no build step.

## What it does

- Email + password login; a 6-digit email code is used only when registering or resetting a password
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

All settings live in the `.env` file in the project root. If your MySQL user or password is not `root` / empty, edit `DB_USER` and `DB_PASS` in `.env`.

## Setup on XAMPP (Windows)

XAMPP uses the same defaults (MySQL user `root`, empty password, port 3306).

1. Start Apache and MySQL in the XAMPP Control Panel.
2. Clone or copy this project into `C:\xampp\htdocs\expense-tracker-php-project`.
3. Run the setup script with XAMPP's PHP:
   ```bat
   C:\xampp\php\php.exe C:\xampp\htdocs\expense-tracker-php-project\scripts\setup.php
   ```
4. Open http://localhost/expense-tracker-php-project/ and sign in with the demo login above.


## Email / verification code

By default no mail server is set. BirrTrack then writes the code to `storage/dev-otp.log` and also shows it on the verification page so you can verify your account or reset your password. To send real email, run `composer install` in the project folder and set the `MAIL_*` values in `.env`.

## If clean URLs give 404

Enable `rewrite_module`: WAMP tray icon → Apache → Apache modules → `rewrite_module`. The app falls back to `index.php/...` links when the module is off.

## Tests and CI (GitHub Actions)

Every push to `main` (and every pull request) runs `.github/workflows/ci.yml` on GitHub. No deploy is needed. It runs:

1. PHP syntax check on all PHP files
2. MySQL 8 service, then `scripts/setup.php` creates `expense_tracker` and the demo data
3. PHPUnit unit tests (`tests/HelpersTest.php`, `tests/MailerTest.php`, `tests/DatabaseTest.php`)
4. End-to-end smoke test (`tests/smoke.sh`) against the PHP built-in server: wrong and correct password, code page, resend cooldown, wrong and correct code, dashboard data, every main page, create a transaction, logout

See the results in the repo's **Actions** tab. If a run fails, the workflow saves the log to the `ci-log` branch in `ci-failure.log`.

You can run the same checks on your PC (Git Bash, PHP 8.1+ with `pdo_mysql`, MySQL running):

```bash
bash tests/ci_run.sh
```

If your MySQL user or password is not `root` / empty, edit `DB_USER` and `DB_PASS` in `.env` first.

## Layout

- `.env` — project settings (app name, database, mail)
- `index.php` — route table / front controller
- `src/` — bootstrap, env loader, config, Mailer, controllers
- `templates/` — PHP view templates
- `assets/` — app CSS and Alpine.js components (custom select + calendar)
- `database/schema.sql` — tables
- `scripts/setup.php` — creates the database and demo data
- `storage/` — logs (dev OTP log)
- `tests/` — PHPUnit tests, smoke test, CI runner script
- `.github/workflows/ci.yml` — GitHub Actions workflow

## Security notes

- Passwords and OTP codes are stored with bcrypt.
- OTP: 10 minute expiry, 5 attempts, single use, 60 second resend cooldown.
- Login lock: 5 failed attempts in 15 minutes locks the account for 15 minutes.
- CSRF token on every POST; prepared statements everywhere; output escaped with `e()`.
- Web access to `src/`, `templates/`, `scripts/`, `storage/`, `database/` is blocked (403).
