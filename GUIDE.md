# BirrTrack - Setup and Run Guide

This guide helps anyone who clones this repo set up and run BirrTrack on their own computer. BirrTrack is a small personal expense tracker for Ethiopian Birr (ETB). It uses PHP 8, MySQL, and PDO. There is no framework and no build step.

## What you need before you start

- PHP 8.1 or newer, with these extensions: pdo_mysql, mbstring, curl, dom, xml, xmlwriter
- MySQL 8 (or MariaDB 10.5+)
- A web server: Apache 2.4 with rewrite_module enabled, or the PHP built-in server for local testing
- Git and Composer (Composer is only needed for real email sending)

## Step 1 - Clone the repo

git clone https://github.com/dilaferaw/expense-tracker-php-project.git
cd expense-tracker-php-project

## Step 2 - Check the .env file

This repo ships a .env file with default settings. Open it and check these values:

- DB_HOST - MySQL host, default 127.0.0.1
- DB_PORT - MySQL port, default 3306
- DB_NAME - database name, default expense_tracker
- DB_USER - MySQL user, default root
- DB_PASS - MySQL password, default empty
- APP_ENV - keep local for development
- MAIL_* - leave empty to use dev mode (codes written to storage/dev-otp.log and shown on screen)

If your MySQL user or password is not root / empty, edit DB_USER and DB_PASS.

## Step 3 - Install PHP dependencies (optional)

PHPMailer is only needed for real email. Skip this step if you only want dev mode.

composer install

## Step 4 - Start MySQL

Make sure the MySQL service is running.

- WAMP: tray icon must be green.
- XAMPP: start MySQL in the Control Panel.
- Linux/macOS: start the mysql service with your system tool.

## Step 5 - Create the database and demo data

Run the setup script with your PHP binary.

Windows (XAMPP):
C:\xampp\php\php.exe C:\xampp\htdocs\expense-tracker-php-project\scripts\setup.php

Windows (WAMP):
C:\wamp64\bin\php\php8.x.x\php.exe C:\wamp64\www\expense-tracker-php-project\scripts\setup.php

Linux/macOS:
php scripts/setup.php

The script creates the expense_tracker database, all tables, a demo user, and sample data. It is safe to run again.

## Step 6 - Run the app

Option A - Apache (WAMP/XAMPP):
1. Put the project in htdocs (XAMPP) or www (WAMP).
2. Open http://localhost/expense-tracker-php-project/.

Option B - PHP built-in server (quick local test):
php -S 127.0.0.1:8000 -t .
Then open http://127.0.0.1:8000/.

## Step 7 - Sign in

Use the demo account:
- Email: demo@example.com
- Password: demo1234

Registration and password reset need a 6-digit code. In dev mode (no MAIL_HOST set) the code is written to storage/dev-otp.log and also shown on the verification page.

## Email / verification code

By default no mail server is set. BirrTrack then writes the code to storage/dev-otp.log and also shows it on the verification page. To send real email, run composer install in the project folder and set the MAIL_* values in .env.

## If clean URLs give 404

Enable rewrite_module: WAMP tray icon -> Apache -> Apache modules -> rewrite_module. The app falls back to index.php/... links when the module is off.

## Running the tests

You can run the same checks as CI on your PC (Git Bash, PHP 8.1+ with pdo_mysql, MySQL running):

bash tests/ci_run.sh

If your MySQL user or password is not root / empty, edit DB_USER and DB_PASS in .env first.

## Project layout

- .env - project settings (app name, database, mail)
- index.php - route table / front controller
- src/ - bootstrap, env loader, config, Mailer, controllers
- templates/ - PHP view templates
- assets/ - app CSS and Alpine.js components (custom select + calendar)
- database/schema.sql - tables
- scripts/setup.php - creates the database and demo data
- storage/ - logs (dev OTP log)
- tests/ - PHPUnit tests, smoke test, CI runner script
- .github/workflows/ci.yml - GitHub Actions workflow

## Security notes

- Passwords and OTP codes are stored with bcrypt.
- OTP: 10 minute expiry, 5 attempts, single use, 60 second resend cooldown.
- Login lock: 5 failed attempts in 15 minutes locks the account for 15 minutes.
- CSRF token on every POST; prepared statements everywhere; output escaped with e().
- Web access to src/, templates/, scripts/, storage/, database/ is blocked (403).
