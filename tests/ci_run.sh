#!/usr/bin/env bash
# Runs all CI checks: PHP syntax lint, database setup, PHPUnit unit tests,
# then the end-to-end smoke test against the PHP built-in server.
set -uo pipefail

cd "$(dirname "$0")/.."

echo "=== 0. PHP syntax check ==="
lint_failed=0
while IFS= read -r -d '' f; do
  php -l "$f" || lint_failed=1
done < <(find . -path ./vendor -prune -o -path ./.git -prune -o -name '*.php' -print0)
if [ "$lint_failed" != "0" ]; then
  echo "LINT FAILED"
  exit 1
fi

echo "=== 1. Reset and setup database and demo data ==="
# Reset the database so smoke tests start from a clean seeded state.
php -r '
  define("APP_BOOTSTRAPPED", true);
  $_SERVER["SCRIPT_NAME"] = "/index.php";
  $config = require "src/config.php";
  $db = $config["db"];
  $pdo = new PDO("mysql:host=".$db["host"].";port=".(int)($db["port"] ?? 3306).";charset=utf8mb4", (string)$db["user"], (string)$db["pass"], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
  $name = (string)$db["name"];
  $pdo->exec("DROP DATABASE IF EXISTS `".$name."`");
  $pdo->exec("CREATE DATABASE `".$name."` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
  echo "Database reset.\n";
'
if ! php scripts/setup.php; then
  echo "SETUP FAILED"
  exit 1
fi

echo "=== 2. PHPUnit unit tests ==="
if ! curl -sSLo phpunit-10.phar https://phar.phpunit.de/phpunit-10.phar; then
  echo "PHPUNIT DOWNLOAD FAILED"
  exit 1
fi
if ! php phpunit-10.phar --configuration phpunit.xml; then
  echo "PHPUNIT FAILED"
  exit 1
fi

echo "=== 3. Start PHP server ==="
php -S 127.0.0.1:8000 > /tmp/php-server.log 2>&1 &
SERVER_PID=$!
trap 'kill $SERVER_PID 2>/dev/null || true' EXIT
for i in $(seq 1 40); do
  if curl -s -o /dev/null http://127.0.0.1:8000/index.php/login; then
    break
  fi
  sleep 0.5
done
echo "--- server log so far ---"
cat /tmp/php-server.log || true

echo "=== 4. End-to-end smoke test ==="
if ! bash tests/smoke.sh; then
  echo "SMOKE FAILED"
  echo "--- server log ---"
  cat /tmp/php-server.log || true
  exit 1
fi

echo "=== ALL CI CHECKS PASSED ==="