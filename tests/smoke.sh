#!/usr/bin/env bash
# End-to-end smoke test. Run against a local PHP server on 127.0.0.1:8000
# after scripts/setup.php has created the database and demo data.
set -euo pipefail

HOST="http://127.0.0.1:8000"
BASE="$HOST/index.php"
JAR="$(mktemp)"
TMP="$(mktemp -d)"
trap 'rm -rf "$JAR" "$TMP"' EXIT

pass() { echo "PASS: $1"; }
fail() {
  echo "FAIL: $1" >&2
  if [ -f /tmp/php-server.log ]; then
    echo "--- server log ---" >&2
    cat /tmp/php-server.log >&2
  fi
  exit 1
}

token_from() {
  grep -oE 'name="_token" value="[a-f0-9]+"' "$1" | head -n1 | sed -E 's/.*value="([a-f0-9]+)"/\1/'
}

option_value() {
  grep -oE "<option value=\"[0-9]+\"[^>]*>${2}</option>" "$1" | head -n1 | sed -E 's/^<option value="([0-9]+)".*/\1/'
}

# 1. Login page loads
code=$(curl -sS -o "$TMP/login.html" -w '%{http_code}' -c "$JAR" "$BASE/login")
[ "$code" = "200" ] || fail "GET /login returned $code"
grep -q 'Welcome back' "$TMP/login.html" || fail "login page content missing"
pass "login page loads (200)"

# 2. Private source files are blocked
code=$(curl -sS -o "$TMP/private.html" -w '%{http_code}' "$HOST/src/bootstrap.php")
[ "$code" = "403" ] || fail "direct /src/bootstrap.php returned $code"
grep -q 'Forbidden' "$TMP/private.html" || fail "private file did not say Forbidden"
pass "private source files are blocked (403)"

# 3. Dashboard needs login
code=$(curl -sS -o /dev/null -w '%{http_code}' -b "$JAR" "$BASE/dashboard")
[ "$code" = "302" ] || fail "GET /dashboard without login returned $code"
pass "dashboard needs login (302)"

# 4. Wrong password is rejected
token=$(token_from "$TMP/login.html")
[ -n "$token" ] || fail "no CSRF token on login page"
code=$(curl -sS -o "$TMP/login-bad.html" -w '%{http_code}' -b "$JAR" -c "$JAR" \
  -d "_token=$token" --data-urlencode "email=demo@example.com" --data-urlencode "password=wrong-password" "$BASE/login")
[ "$code" = "200" ] || fail "wrong password returned $code"
grep -q 'Invalid email or password' "$TMP/login-bad.html" || fail "wrong password message missing"
pass "wrong password is rejected"

# 5. Correct password goes to the code page
token=$(token_from "$TMP/login-bad.html")
code=$(curl -sS -o /dev/null -D "$TMP/h1.txt" -w '%{http_code}' -b "$JAR" -c "$JAR" \
  -d "_token=$token" --data-urlencode "email=demo@example.com" --data-urlencode "password=demo1234" "$BASE/login")
[ "$code" = "302" ] || fail "login returned $code"
grep -qiE '^location:.*verify' "$TMP/h1.txt" || fail "login did not redirect to /verify"
pass "password step redirects to code page"

# 6. Code page shows the dev code (no SMTP in CI)
code=$(curl -sS -o "$TMP/verify.html" -w '%{http_code}' -b "$JAR" -c "$JAR" "$BASE/verify")
[ "$code" = "200" ] || fail "GET /verify returned $code"
grep -q 'Check your email' "$TMP/verify.html" || fail "verify page content missing"
devcode=$(grep -oE 'Your code is <strong[^>]*>[0-9]{6}</strong>' "$TMP/verify.html" | head -n1 | grep -oE '[0-9]{6}' || true)
[ -n "$devcode" ] || fail "dev code not shown on verify page"
pass "code page shows the 6-digit code ($devcode)"

# 7. Resend inside the 60 second cooldown is blocked
token=$(token_from "$TMP/verify.html")
code=$(curl -sS -o /dev/null -w '%{http_code}' -b "$JAR" -c "$JAR" -d "_token=$token" "$BASE/verify/resend")
[ "$code" = "302" ] || fail "resend returned $code"
curl -sS -o "$TMP/verify2.html" -b "$JAR" -c "$JAR" "$BASE/verify"
grep -q 'Please wait' "$TMP/verify2.html" || fail "resend cooldown message missing"
pass "resend cooldown works"

# 8. Wrong code is rejected
token=$(token_from "$TMP/verify2.html")
code=$(curl -sS -o "$TMP/verify-bad.html" -w '%{http_code}' -b "$JAR" -c "$JAR" -d "_token=$token" -d "code=000000" "$BASE/verify")
[ "$code" = "200" ] || fail "wrong code returned $code"
grep -q 'Incorrect code' "$TMP/verify-bad.html" || fail "wrong code message missing"
pass "wrong code is rejected"

# 9. Correct code signs in
token=$(token_from "$TMP/verify-bad.html")
code=$(curl -sS -o /dev/null -D "$TMP/h2.txt" -w '%{http_code}' -b "$JAR" -c "$JAR" -d "_token=$token" --data-urlencode "code=$devcode" "$BASE/verify")
[ "$code" = "302" ] || fail "verify returned $code"
grep -qiE '^location:.*dashboard' "$TMP/h2.txt" || fail "verify did not redirect to /dashboard"
pass "correct code signs in"

# 10. Dashboard shows real data
curl -sS -o "$TMP/dash.html" -b "$JAR" -c "$JAR" "$BASE/dashboard"
grep -q 'Hello, Demo' "$TMP/dash.html" || fail "dashboard greeting missing"
grep -q 'ETB 75,265.00' "$TMP/dash.html" || fail "dashboard total balance missing"
grep -q 'Telebirr' "$TMP/dash.html" || fail "dashboard holdings missing"
pass "dashboard shows balances and holdings"

# 11. Main pages render
for entry in "reports:By category" "holdings:Add holding" "categories:Add category" "transfers:New transfer" "transactions:New transaction" "profile:Change password" "/transactions/new:Save transaction"; do
  page_path="${entry%%:*}"
  page_text="${entry#*:}"
  code=$(curl -sS -o "$TMP/page.html" -w '%{http_code}' -b "$JAR" -c "$JAR" "$BASE/${page_path#/}")
  [ "$code" = "200" ] || fail "GET $page_path returned $code"
  grep -q "$page_text" "$TMP/page.html" || fail "GET $page_path missing text: $page_text"
done
pass "all main pages load"

# 12. Create a transaction through the form
curl -sS -o "$TMP/new.html" -b "$JAR" -c "$JAR" "$BASE/transactions/new"
token=$(token_from "$TMP/new.html")
holding=$(option_value "$TMP/new.html" "CBE")
category=$(option_value "$TMP/new.html" "Food &amp; Drinks")
[ -n "$holding" ] || fail "CBE option not found on transaction form"
[ -n "$category" ] || fail "Food & Drinks option not found on transaction form"
code=$(curl -sS -o /dev/null -D "$TMP/h3.txt" -w '%{http_code}' -b "$JAR" -c "$JAR" \
  -d "_token=$token" -d "type=expense" -d "amount=123.45" -d "holding_id=$holding" -d "category_id=$category" \
  --data-urlencode "occurred_at=2026-01-15T10:00" --data-urlencode "note=CI smoke test" "$BASE/transactions")
[ "$code" = "302" ] || fail "create transaction returned $code"
grep -qiE '^location:.*transactions' "$TMP/h3.txt" || fail "create transaction did not redirect"
curl -sS -o "$TMP/tx.html" -b "$JAR" -c "$JAR" "$BASE/transactions"
grep -q 'CI smoke test' "$TMP/tx.html" || fail "new transaction not listed"
grep -q 'ETB 123.45' "$TMP/tx.html" || fail "new transaction amount not listed"
pass "new transaction is saved and listed"

# 13. Logout
token=$(token_from "$TMP/dash.html")
code=$(curl -sS -o /dev/null -w '%{http_code}' -b "$JAR" -c "$JAR" -d "_token=$token" "$BASE/logout")
[ "$code" = "302" ] || fail "logout returned $code"
code=$(curl -sS -o /dev/null -w '%{http_code}' -b "$JAR" "$BASE/dashboard")
[ "$code" = "302" ] || fail "dashboard after logout returned $code"
pass "logout works"

echo "ALL SMOKE TESTS PASSED"
