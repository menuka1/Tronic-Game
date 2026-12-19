#!/usr/bin/env bash
# Runs the end-to-end tests on Apache + PHP 8.2 in Docker, for both hosting layouts.
# Needs the dev database container (name in DB_CONTAINER) to be running.
#   bash tests/apache/run.sh
set -euo pipefail
export MSYS_NO_PATHCONV=1   # Git Bash must not rewrite container paths
cd "$(dirname "$0")/../.."

DB_CONTAINER="${DB_CONTAINER:-techquest-mysql}"
DB_PASS="${TEST_DB_ADMIN_PASS:-devroot}"
WEB=techquest-apache-test
NET=techquest-test-net
KEY=$(od -An -N32 -tx1 /dev/urandom | tr -d ' \n')
DATA=$(od -An -N32 -tx1 /dev/urandom | tr -d ' \n')

cleanup() {
    docker rm -f "$WEB" >/dev/null 2>&1 || true
    docker network disconnect "$NET" "$DB_CONTAINER" >/dev/null 2>&1 || true
    docker network rm "$NET" >/dev/null 2>&1 || true
}
trap cleanup EXIT
cleanup

docker build -q -t techquest-apache tests/apache >/dev/null
docker network create "$NET" >/dev/null
docker network connect "$NET" "$DB_CONTAINER"
docker run -d --name "$WEB" --network "$NET" techquest-apache >/dev/null

# Copy the application without local secrets or runtime files.
docker exec "$WEB" mkdir -p /var/www/techquest
tar --exclude=./.env --exclude=./dev-accounts.local.txt --exclude='./storage/*/*[!s]' \
    --exclude='./public/uploads/*[!s]' -cf - . | docker exec -i "$WEB" tar -xf - -C /var/www/techquest
docker exec "$WEB" sh -c 'cd /var/www/techquest && for d in storage/*/; do find "$d" -type f ! -name .gitkeep -delete; done; chown -R www-data:www-data storage'

status=0
echo "PHP syntax on $(docker exec "$WEB" php -r 'echo PHP_VERSION;')"
docker exec "$WEB" sh -c 'cd /var/www/techquest && find . -name "*.php" -exec php -l {} \; | grep -v "^No syntax errors" || true'

for port in 80 81; do
    echo
    echo "=== Apache, $([ $port = 80 ] && echo 'document root = public/' || echo 'document root = project folder') ==="
    docker exec -i "$WEB" sh -c 'cat > /var/www/techquest/.env' <<ENV
APP_ENV=testing
APP_DEBUG=1
APP_URL=http://127.0.0.1:$port
APP_KEY=$KEY
DATA_KEY=$DATA
DB_HOST=$DB_CONTAINER
DB_PORT=3306
DB_NAME=techquest_test
DB_USER=root
DB_PASS=$DB_PASS
ENV
    docker exec -u www-data -e TEST_BASE_URL="http://127.0.0.1:$port" -e TEST_APP_KEY="$KEY" -e TEST_DATA_KEY="$DATA" \
        -e TEST_DB_HOST="$DB_CONTAINER" -e TEST_DB_PORT=3306 -e TEST_DB_ADMIN_PASS="$DB_PASS" \
        "$WEB" php /var/www/techquest/tests/run.php | grep -vE '^\s+ok ' || status=1

    echo "File protection"
    docker exec -u www-data "$WEB" sh -c '
        cd /var/www/techquest
        echo "secret-log-line" > storage/logs/app.log
        echo "secret-export" > storage/exports/probe.txt'
    paths="/.env /.gitignore /app/helpers.php /config/database.php /bootstrap/app.php /routes/web.php
        /database/migrations/001_schema.sql /storage/logs/app.log /storage/exports/probe.txt /bin/install.php /bin/decrypt.php
        /tests/run.php /README.md /docker-compose.yml /dev-accounts.local.txt /assets/"
    bad=0
    for p in $paths; do
        out=$(docker exec "$WEB" curl -s -w '\n%{http_code}' "http://127.0.0.1:$port$p")
        code=${out##*$'\n'}
        if [[ $code == 200 ]] || grep -qE 'secret-|APP_KEY|DATA_KEY|DB_PASS|CREATE TABLE|<\?php|Index of' <<<"$out"; then
            echo "  FAIL  $p is exposed (HTTP $code)"; bad=1; status=1
        fi
    done
    [ $bad = 0 ] && echo "  ok    $(wc -w <<<"$paths") private paths are blocked"
    for p in /assets/css/app.css /assets/js/game.js /assets/js/audio.js /assets/images/logos/3dshop.png; do
        code=$(docker exec "$WEB" curl -s -o /dev/null -w '%{http_code}' "http://127.0.0.1:$port$p")
        [ "$code" = 200 ] || { echo "  FAIL  $p returned $code"; status=1; }
    done
done

echo
echo "Apache and PHP errors:"
docker logs "$WEB" 2>&1 | grep -iE 'PHP (Fatal|Warning|Notice|Deprecated|Parse)|\[(crit|alert|emerg)\]' | head -10 || echo "  none in the server log"
docker exec "$WEB" sh -c 'grep -iE "PHP (Fatal|Warning|Notice|Deprecated|Parse)" /var/www/techquest/storage/logs/app.log | head -10 || true'
exit $status
