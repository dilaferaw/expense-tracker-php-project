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
  grep -oE "<option value=\"[0-9]+\"[^>]*>[^<]*${2}[^<]*</option>" "$1" | head -n1 | sed -E 's/^<option value="([0-9]+)".*/\1/'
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

# 5. Correct password signs in directly (no OTP for normal login)
token=$(token_from "$TMP/login-bad.html")
code=$(curl -sS -o /dev/null -D "$TMP/h1.txt" -w '%{http_code}' -b "$JAR" -c "$JAR" \
  -d "_token=$token" --data-urlencode "email=demo@example.com" --data-urlencode "password=demo1234" "$BASE/login")
[ "$code" = "302" ] || fail "login returned $code"
grep -qiE '^location:.*dashboard' "$TMP/h1.txt" || fail "login did not redirect to /dashboard"
pass "correct password signs in directly"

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

# ------------------------------------------------------------------
# Extra coverage
# ------------------------------------------------------------------

# 14. Registration page + validation
code=$(curl -sS -o "$TMP/reg.html" -w '%{http_code}' -c "$JAR" "$BASE/register")
[ "$code" = "200" ] || fail "GET /register returned $code"
grep -q 'Create your account' "$TMP/reg.html" || fail "register page content missing"
token=$(token_from "$TMP/reg.html")
code=$(curl -sS -o "$TMP/reg-bad.html" -w '%{http_code}' -b "$JAR" -c "$JAR" \
  -d "_token=$token" --data-urlencode "name=" --data-urlencode "email=" --data-urlencode "password=" --data-urlencode "password_confirm=" "$BASE/register")
[ "$code" = "200" ] || fail "invalid register returned $code"
grep -q 'Enter your name' "$TMP/reg-bad.html" || fail "register validation message missing"
pass "registration validation works"

# 15. Registration duplicate email
token=$(token_from "$TMP/reg-bad.html")
code=$(curl -sS -o "$TMP/reg-dup.html" -w '%{http_code}' -b "$JAR" -c "$JAR" \
  -d "_token=$token" --data-urlencode "name=Demo" --data-urlencode "email=demo@example.com" --data-urlencode "password=smokepass1" --data-urlencode "password_confirm=smokepass1" "$BASE/register")
[ "$code" = "200" ] || fail "duplicate register returned $code"
grep -q 'already registered' "$TMP/reg-dup.html" || fail "duplicate email message missing"
pass "duplicate registration is rejected"

# 16. Registration password mismatch
token=$(token_from "$TMP/reg-dup.html")
code=$(curl -sS -o "$TMP/reg-mismatch.html" -w '%{http_code}' -b "$JAR" -c "$JAR" \
  -d "_token=$token" --data-urlencode "name=Demo" --data-urlencode "email=new@example.com" --data-urlencode "password=smokepass1" --data-urlencode "password_confirm=otherpass1" "$BASE/register")
[ "$code" = "200" ] || fail "mismatch register returned $code"
grep -q 'Passwords do not match' "$TMP/reg-mismatch.html" || fail "password mismatch message missing"
pass "registration password mismatch is rejected"

# 17. Forgot password page + validation
code=$(curl -sS -o "$TMP/forgot.html" -w '%{http_code}' -c "$JAR" "$BASE/forgot")
[ "$code" = "200" ] || fail "GET /forgot returned $code"
grep -q 'Forgot your password?' "$TMP/forgot.html" || fail "forgot page content missing"
token=$(token_from "$TMP/forgot.html")
code=$(curl -sS -o "$TMP/forgot-bad.html" -w '%{http_code}' -b "$JAR" -c "$JAR" \
  -d "_token=$token" --data-urlencode "email=not-an-email" "$BASE/forgot")
[ "$code" = "200" ] || fail "invalid forgot returned $code"
grep -q 'Enter a valid email' "$TMP/forgot-bad.html" || fail "forgot validation message missing"
pass "forgot password validation works"

token=$(token_from "$TMP/forgot-bad.html")
code=$(curl -sS -o "$TMP/forgot-unknown.html" -w '%{http_code}' -b "$JAR" -c "$JAR" \
  -d "_token=$token" --data-urlencode "email=nobody@example.com" "$BASE/forgot")
[ "$code" = "200" ] || fail "unknown forgot returned $code"
grep -q 'No account found' "$TMP/forgot-unknown.html" || fail "forgot unknown message missing"
pass "forgot password unknown email is rejected"

token=$(token_from "$TMP/forgot-unknown.html")
code=$(curl -sS -o /dev/null -D "$TMP/hforgot.txt" -w '%{http_code}' -b "$JAR" -c "$JAR" \
  -d "_token=$token" --data-urlencode "email=demo@example.com" "$BASE/forgot")
[ "$code" = "302" ] || fail "forgot submit returned $code"
grep -qiE '^location:.*verify' "$TMP/hforgot.txt" || fail "forgot did not redirect to /verify"
pass "forgot password sends code and redirects to verify"

# 18. Verify page access control
code=$(curl -sS -o /dev/null -w '%{http_code}' -b "$JAR" "$BASE/verify")
# With otp session present from forgot, should be 200
[ "$code" = "200" ] || fail "GET /verify returned $code"
pass "verify page loads with pending OTP"

# verify wrong code
curl -sS -o "$TMP/verify.html" -b "$JAR" -c "$JAR" "$BASE/verify"
token=$(token_from "$TMP/verify.html")
code=$(curl -sS -o "$TMP/verify-bad.html" -w '%{http_code}' -b "$JAR" -c "$JAR" \
  -d "_token=$token" -d "code=000000" "$BASE/verify")
[ "$code" = "200" ] || fail "wrong verify returned $code"
grep -q 'Incorrect code' "$TMP/verify-bad.html" || fail "wrong verify message missing"
pass "OTP wrong code is rejected"

# 19. Re-login as demo for CRUD tests
curl -sS -o "$TMP/login2.html" -c "$JAR" "$BASE/login" >/dev/null
token=$(token_from "$TMP/login2.html")
code=$(curl -sS -o /dev/null -w '%{http_code}' -b "$JAR" -c "$JAR" \
  -d "_token=$token" --data-urlencode "email=demo@example.com" --data-urlencode "password=demo1234" "$BASE/login")
[ "$code" = "302" ] || fail "re-login returned $code"
pass "re-login for CRUD tests"

# 20. Holdings CRUD
curl -sS -o "$TMP/holdings.html" -b "$JAR" -c "$JAR" "$BASE/holdings"
code=$(curl -sS -o /dev/null -w '%{http_code}' -b "$JAR" -c "$JAR" "$BASE/holdings")
[ "$code" = "200" ] || fail "GET /holdings returned $code"
token=$(token_from "$TMP/holdings.html")
code=$(curl -sS -o /dev/null -D "$TMP/hh.txt" -w '%{http_code}' -b "$JAR" -c "$JAR" \
  -d "_token=$token" --data-urlencode "name=Smoke Holding" -d "type=cash" -d "opening_balance=10.00" "$BASE/holdings")
[ "$code" = "302" ] || fail "add holding returned $code"
curl -sS -o "$TMP/holdings2.html" -b "$JAR" -c "$JAR" "$BASE/holdings"
grep -q 'Smoke Holding' "$TMP/holdings2.html" || fail "new holding not listed"
pass "holding is added"

holding_id=$(perl -0777 -ne 'if (/Smoke Holding.*?\/holdings\/(\d+)\/update/s) { print $1 }' "$TMP/holdings2.html")
[ -n "$holding_id" ] || fail "could not find holding id"
# find the one for Smoke Holding by parsing; use last update link
token=$(token_from "$TMP/holdings2.html")
code=$(curl -sS -o /dev/null -w '%{http_code}' -b "$JAR" -c "$JAR" \
  -d "_token=$token" --data-urlencode "name=Smoke Holding Renamed" -d "type=cash" -d "opening_balance=10.00" "$BASE/holdings/$holding_id/update")
[ "$code" = "302" ] || fail "update holding returned $code"
curl -sS -o "$TMP/holdings3.html" -b "$JAR" -c "$JAR" "$BASE/holdings"
grep -q 'Smoke Holding Renamed' "$TMP/holdings3.html" || fail "holding update not reflected"
pass "holding is updated"

token=$(token_from "$TMP/holdings3.html")
# delete the renamed holding (no transactions)
code=$(curl -sS -o /dev/null -w '%{http_code}' -b "$JAR" -c "$JAR" -d "_token=$token" "$BASE/holdings/$holding_id/delete")
[ "$code" = "302" ] || fail "delete holding returned $code"
curl -sS -o "$TMP/holdings4.html" -b "$JAR" -c "$JAR" "$BASE/holdings"
if grep -q 'Smoke Holding Renamed' "$TMP/holdings4.html"; then fail "holding not deleted"; fi
pass "holding is deleted"

# 21. Categories CRUD
curl -sS -o "$TMP/cats.html" -b "$JAR" -c "$JAR" "$BASE/categories"
token=$(token_from "$TMP/cats.html")
code=$(curl -sS -o /dev/null -w '%{http_code}' -b "$JAR" -c "$JAR" \
  -d "_token=$token" --data-urlencode "name=SmokeCat" -d "kind=expense" "$BASE/categories")
[ "$code" = "302" ] || fail "add category returned $code"
curl -sS -o "$TMP/cats2.html" -b "$JAR" -c "$JAR" "$BASE/categories"
grep -q 'SmokeCat' "$TMP/cats2.html" || fail "new category not listed"
pass "category is added"

cat_id=$(grep -oE '/categories/[0-9]+/delete' "$TMP/cats2.html" | head -n1 | grep -oE '[0-9]+')
# find the SmokeCat delete link specifically: parse all and pick last? Use grep with context
cat_id=$(perl -0777 -ne 'if (/SmokeCat.*?\/categories\/(\d+)\/delete/s) { print $1 }' "$TMP/cats2.html")
[ -n "$cat_id" ] || fail "could not find category id"
token=$(token_from "$TMP/cats2.html")
code=$(curl -sS -o /dev/null -w '%{http_code}' -b "$JAR" -c "$JAR" -d "_token=$token" "$BASE/categories/$cat_id/delete")
[ "$code" = "302" ] || fail "delete category returned $code"
curl -sS -o "$TMP/cats3.html" -b "$JAR" -c "$JAR" "$BASE/categories"
if grep -q 'SmokeCat' "$TMP/cats3.html"; then fail "category not deleted"; fi
pass "category is deleted"

# 22. Transfers CRUD
curl -sS -o "$TMP/transfers.html" -b "$JAR" -c "$JAR" "$BASE/transfers"
token=$(token_from "$TMP/transfers.html")
# get holding ids for CBE and Telebirr from transaction form instead; use option_value on transfers page
from_h=$(option_value "$TMP/transfers.html" "CBE")
to_h=$(option_value "$TMP/transfers.html" "Telebirr")
[ -n "$from_h" ] || fail "CBE holding not found on transfers form"
[ -n "$to_h" ] || fail "Telebirr holding not found on transfers form"
code=$(curl -sS -o /dev/null -D "$TMP/ht.txt" -w '%{http_code}' -b "$JAR" -c "$JAR" \
  -d "_token=$token" -d "holding_id=$from_h" -d "to_holding_id=$to_h" -d "amount=5.00" \
  --data-urlencode "occurred_at=2026-01-16T10:00" --data-urlencode "note=Smoke transfer" "$BASE/transfers")
[ "$code" = "302" ] || fail "create transfer returned $code"
curl -sS -o "$TMP/transfers2.html" -b "$JAR" -c "$JAR" "$BASE/transfers"
grep -q 'Smoke transfer' "$TMP/transfers2.html" || fail "new transfer not listed"
pass "transfer is saved"

tx_id=$(perl -0777 -ne 'if (/Smoke transfer.*?\/transactions\/(\d+)\/delete/s) { print $1 }' "$TMP/transfers2.html")
[ -n "$tx_id" ] || fail "could not find transfer id"
token=$(token_from "$TMP/transfers2.html")
code=$(curl -sS -o /dev/null -w '%{http_code}' -b "$JAR" -c "$JAR" -d "_token=$token" "$BASE/transactions/$tx_id/delete")
[ "$code" = "302" ] || fail "delete transfer returned $code"
curl -sS -o "$TMP/transfers3.html" -b "$JAR" -c "$JAR" "$BASE/transfers"
if grep -q 'Smoke transfer' "$TMP/transfers3.html"; then fail "transfer not deleted"; fi
pass "transfer is deleted"

# 23. Transaction edit + delete
curl -sS -o "$TMP/new2.html" -b "$JAR" -c "$JAR" "$BASE/transactions/new"
token=$(token_from "$TMP/new2.html")
holding=$(option_value "$TMP/new2.html" "CBE")
category=$(option_value "$TMP/new2.html" "Food &amp; Drinks")
code=$(curl -sS -o /dev/null -w '%{http_code}' -b "$JAR" -c "$JAR" \
  -d "_token=$token" -d "type=expense" -d "amount=9.99" -d "holding_id=$holding" -d "category_id=$category" \
  --data-urlencode "occurred_at=2026-01-17T10:00" --data-urlencode "note=EditMe" "$BASE/transactions")
[ "$code" = "302" ] || fail "create tx2 returned $code"
curl -sS -o "$TMP/txlist.html" -b "$JAR" -c "$JAR" "$BASE/transactions"
grep -q 'EditMe' "$TMP/txlist.html" || fail "tx2 not listed"
pass "second transaction saved"

edit_id=$(perl -0777 -ne 'if (/EditMe.*?\/transactions\/(\d+)\/edit/s) { print $1 }' "$TMP/txlist.html")
[ -n "$edit_id" ] || fail "could not find tx edit id"
curl -sS -o "$TMP/edit.html" -b "$JAR" -c "$JAR" "$BASE/transactions/$edit_id/edit"
token=$(token_from "$TMP/edit.html")
holding=$(option_value "$TMP/edit.html" "CBE")
category=$(option_value "$TMP/edit.html" "Food &amp; Drinks")
code=$(curl -sS -o /dev/null -D "$TMP/he.txt" -w '%{http_code}' -b "$JAR" -c "$JAR" \
  -d "_token=$token" -d "type=expense" -d "amount=9.99" -d "holding_id=$holding" -d "category_id=$category" \
  --data-urlencode "occurred_at=2026-01-17T10:00" --data-urlencode "note=Edited" "$BASE/transactions/$edit_id/update")
[ "$code" = "302" ] || fail "update transaction returned $code"
curl -sS -o "$TMP/txlist2.html" -b "$JAR" -c "$JAR" "$BASE/transactions"
grep -q 'Edited' "$TMP/txlist2.html" || fail "transaction update not reflected"
pass "transaction is updated"

del_id=$(perl -0777 -ne 'if (/Edited.*?\/transactions\/(\d+)\/delete/s) { print $1 }' "$TMP/txlist2.html")
[ -n "$del_id" ] || fail "could not find tx delete id"
token=$(token_from "$TMP/txlist2.html")
code=$(curl -sS -o /dev/null -w '%{http_code}' -b "$JAR" -c "$JAR" -d "_token=$token" "$BASE/transactions/$del_id/delete")
[ "$code" = "302" ] || fail "delete transaction returned $code"
pass "transaction is deleted"

# 24. Reports filtering
code=$(curl -sS -o "$TMP/reports.html" -w '%{http_code}' -b "$JAR" -c "$JAR" "$BASE/reports?from=2026-01-01&to=2026-12-31")
[ "$code" = "200" ] || fail "GET /reports returned $code"
grep -q 'Showing' "$TMP/reports.html" || fail "reports page missing count"
pass "reports page loads"

code=$(curl -sS -o "$TMP/reports2.html" -w '%{http_code}' -b "$JAR" -c "$JAR" "$BASE/reports?from=bad&to=bad")
[ "$code" = "200" ] || fail "GET /reports bad dates returned $code"
pass "reports invalid dates are sanitized"

# 25. Profile update name
curl -sS -o "$TMP/profile.html" -b "$JAR" -c "$JAR" "$BASE/profile"
token=$(token_from "$TMP/profile.html")
code=$(curl -sS -o /dev/null -D "$TMP/hp.txt" -w '%{http_code}' -b "$JAR" -c "$JAR" \
  -d "_token=$token" --data-urlencode "name=Demo Renamed" "$BASE/profile")
[ "$code" = "302" ] || fail "profile update returned $code"
curl -sS -o "$TMP/profile2.html" -b "$JAR" -c "$JAR" "$BASE/profile"
grep -q 'Demo Renamed' "$TMP/profile2.html" || fail "profile name update not reflected"
pass "profile name is updated"

# profile password change wrong current
token=$(token_from "$TMP/profile2.html")
code=$(curl -sS -o "$TMP/profile3.html" -w '%{http_code}' -b "$JAR" -c "$JAR" \
  -d "_token=$token" --data-urlencode "name=Demo Renamed" --data-urlencode "current_password=wrong" --data-urlencode "new_password=newpassword1" --data-urlencode "new_password_confirm=newpassword1" "$BASE/profile")
[ "$code" = "200" ] || fail "wrong current password returned $code"
grep -q 'current password is not correct' "$TMP/profile3.html" || fail "wrong current password message missing"
pass "profile rejects wrong current password"

# revert name to Demo User
token=$(token_from "$TMP/profile3.html")
code=$(curl -sS -o /dev/null -w '%{http_code}' -b "$JAR" -c "$JAR" \
  -d "_token=$token" --data-urlencode "name=Demo User" "$BASE/profile")
[ "$code" = "302" ] || fail "revert name returned $code"
pass "profile name reverted"

# 26. 404 page
code=$(curl -sS -o "$TMP/notfound.html" -w '%{http_code}' -b "$JAR" -c "$JAR" "$BASE/transactions/999999")
[ "$code" = "404" ] || fail "missing transaction returned $code"
grep -qi 'not found' "$TMP/notfound.html" || fail "404 page content missing"
pass "404 page renders"

# 27. CSRF protection
code=$(curl -sS -o "$TMP/csrf.html" -w '%{http_code}' -b "$JAR" -c "$JAR" -d "amount=1" "$BASE/transactions")
[ "$code" = "400" ] || fail "CSRF missing returned $code"
grep -q 'Session expired' "$TMP/csrf.html" || fail "CSRF error message missing"
pass "CSRF protection works"

# 28. Final logout
curl -sS -o "$TMP/dashx.html" -b "$JAR" -c "$JAR" "$BASE/dashboard" >/dev/null
token=$(token_from "$TMP/dashx.html")
code=$(curl -sS -o /dev/null -w '%{http_code}' -b "$JAR" -c "$JAR" -d "_token=$token" "$BASE/logout")
[ "$code" = "302" ] || fail "final logout returned $code"
pass "final logout works"

echo "ALL SMOKE TESTS PASSED"