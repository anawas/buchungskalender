#!/usr/bin/env bash
# Drives the running Buchungskalender over HTTP like a browser would:
# register -> pending login rejected -> admin approves -> login -> book ->
# overlap rejected -> mail logged -> delete booking.
# Prerequisite: `docker compose up --build -d` is running (see SKILL.md).
# Exit code 0 = all checks passed. Run from the repo root.
set -uo pipefail

BASE="${BASE:-http://localhost:${APP_HOST_PORT:-8000}}/index.php"
ADMIN_EMAIL="${ADMIN_EMAIL:-admin-smoke@example.com}"
ADMIN_PW="${ADMIN_PW:-AdminSmoke123}"
WORK="$(mktemp -d /tmp/bk-smoke.XXXXXX)"
PAGE="$WORK/page.html"
USER_EMAIL="gast-$(date +%s)-$RANDOM@example.com"
USER_PW="GastSmoke123"
FAILS=0

pass() { echo "OK:   $1"; }
fail() { echo "FAIL: $1"; FAILS=$((FAILS + 1)); }
# Last CSRF token on the current page (session-scoped, same on every form).
token() { grep -o 'name="csrf_token" value="[^"]*"' "$PAGE" | head -1 | sed 's/.*value="//;s/"$//'; }
# Flash messages rendered on the current page, one per line.
flash() { grep -o '<div class="flash[^>]*>[^<]*' "$PAGE" | sed 's/<[^>]*>//'; }
# get <jar> <action>   /   post <jar> <action> [curl --data-urlencode args...]
get() { curl -s -L -b "$WORK/$1.jar" -c "$WORK/$1.jar" "$BASE?action=$2" -o "$PAGE"; }
post() {
    local jar=$1 action=$2; shift 2
    curl -s -L -b "$WORK/$jar.jar" -c "$WORK/$jar.jar" "$BASE?action=$action" \
        --data-urlencode "csrf_token=$(token)" "$@" -o "$PAGE"
}
expect_flash() { flash | grep -qF "$1" && pass "$2" || fail "$2 (flash: $(flash | tr '\n' ' '))"; }

# 0. Ready?
for _ in $(seq 1 30); do
    code=$(curl -s -o /dev/null -w '%{http_code}' "$BASE") && [ "$code" = 302 ] && break
    sleep 1
done
[ "${code:-}" = 302 ] && pass "App antwortet (302 -> Login)" || { fail "App nicht erreichbar unter $BASE (HTTP ${code:-none})"; exit 1; }

# 1. Admin exists (idempotent upsert; stty warnings on piped stdin are harmless)
echo "$ADMIN_PW" | docker compose exec -T app php scripts/create-admin.php "$ADMIN_EMAIL" >/dev/null 2>&1 \
    && pass "Admin $ADMIN_EMAIL angelegt/aktualisiert" || fail "create-admin.php"

# 2. Register
get u register
post u do_register --data-urlencode "email=$USER_EMAIL" --data-urlencode "password=$USER_PW"
expect_flash "Ihr Kontoantrag wurde gespeichert" "Registrierung $USER_EMAIL"

# 3. Login while pending must be rejected
get u login
post u do_login --data-urlencode "email=$USER_EMAIL" --data-urlencode "password=$USER_PW"
expect_flash "wartet noch auf die Freigabe" "Login vor Freigabe abgelehnt"

# 4. Admin logs in and approves
get a login
post a do_login --data-urlencode "email=$ADMIN_EMAIL" --data-urlencode "password=$ADMIN_PW"
expect_flash "Sie sind angemeldet" "Admin-Login"
get a admin
uid=$(grep -A12 -F "$USER_EMAIL" "$PAGE" | grep -o 'name="id" value="[0-9]*"' | head -1 | grep -o '[0-9]*')
[ -n "$uid" ] && pass "Antrag in Administration sichtbar (id=$uid)" || fail "Antrag nicht in Administration"
post a approve_user --data-urlencode "id=$uid" --data-urlencode "status=approved"
expect_flash "Der Kontoantrag wurde aktualisiert" "Antrag freigegeben"

# 5. User logs in
get u login
post u do_login --data-urlencode "email=$USER_EMAIL" --data-urlencode "password=$USER_PW"
expect_flash "Sie sind angemeldet" "User-Login nach Freigabe"

# 6. Booking (random month far in the future to avoid collisions with old data)
y=$((2040 + RANDOM % 50)); m=$(printf '%02d' $((RANDOM % 12 + 1)))
post u create_booking --data-urlencode "start_date=$y-$m-10" --data-urlencode "end_date=$y-$m-14"
expect_flash "Die Buchung wurde angelegt" "Buchung $y-$m-10..14 angelegt"
grep -qF "10.$m.$y" "$PAGE" && pass "Buchung im Dashboard sichtbar" || fail "Buchung nicht im Dashboard"

# 7. Overlap rejected
post u create_booking --data-urlencode "start_date=$y-$m-12" --data-urlencode "end_date=$y-$m-16"
expect_flash "überschneidet sich" "Überschneidung abgelehnt"

# 8. Confirmation mail written to the log (APP_MAIL_ENABLED=false)
docker compose exec -T app grep -qF "10.$m.$y bis 14.$m.$y" /tmp/buchungskalender-mail.log \
    && pass "Bestätigungsmail im Mail-Log" || fail "Keine Mail im Mail-Log"

# 9. Delete own booking (user has exactly one)
get u dashboard
bid=$(grep -o 'name="booking_ids\[\]" value="[0-9]*' "$PAGE" | head -1 | grep -o '[0-9]*$')
post u delete_bookings --data-urlencode "delete_single=$bid"
expect_flash "Die Buchung wurde gelöscht" "Buchung gelöscht"

echo "Letzte Seite: $PAGE"
[ "$FAILS" -eq 0 ] && echo "SMOKE OK" || { echo "SMOKE FAILED ($FAILS)"; exit 1; }
