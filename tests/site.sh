#!/usr/bin/env bash
# Run only with a new jtqa database and fresh, extracted Joomla.
set -euo pipefail
cms=$(realpath "${1:?Joomla root}")
[[ ${PGDATABASE:?} == jtqa* ]]
test -f "$cms/installation/joomla.php"
test ! -e "$cms/configuration.php"
export JT_ADMIN_PASSWORD="$(openssl rand -hex 16)"
php "$cms/installation/joomla.php" install -n --site-name=JT --admin-user=Tester \
  --admin-username=jtadmin --admin-password="$JT_ADMIN_PASSWORD" --admin-email=test@example.org \
  --db-type=pgsql --db-host="$PGHOST" --db-user="$PGUSER" --db-name="$PGDATABASE" \
  --db-prefix=jt_ --db-pass="$PGPASSWORD"
mkdir -p "$cms/language/tr-TR" "$cms/administrator/language/tr-TR"
cp tests/langmetadata.xml "$cms/language/tr-TR/"
cp tests/langmetadata.xml "$cms/administrator/language/tr-TR/"
case ${2:-} in
    --updates) package=archive/1.1.0/pkg_jtforum-1.1.0.zip ;;
    --sef)     package=archive/1.1.2/pkg_jtforum-1.1.2.zip ;;
    *)         package=dist/pkg_jtforum-preview.zip ;;
esac
php "$cms/cli/joomla.php" extension:install --path="$PWD/$package"
echo "::notice::PostgreSQL $(psql -XAtc 'SHOW server_version')"
psql -X -f tests/fixture.sql
php "$cms/cli/joomla.php" config:set live_site=http://127.0.0.1:9101 sef=0 mailer=smtp smtphost=127.0.0.1 smtpport=1026 smtpsecure=none
if [[ ${2:-} != --updates ]]; then
    export JT_PASSWORD="$(openssl rand -hex 16)"
    php "$cms/cli/joomla.php" user:reset-password --username=qa1 --password="$JT_PASSWORD" -n
    if [[ ${2:-} == --sef ]]; then
        bash tests/aliases.sh "$cms"
        php "$cms/cli/joomla.php" config:set sef=1 sef_rewrite=1
    else
        php tests/attachments.php "$cms"
        php -d disable_functions=imagecreatefromstring tests/attachments.php "$cms" --no-decoder
        php tests/support.php "$cms"
        python3 tests/integration.py "$cms"
    fi
    php "$cms/cli/joomla.php" finder:index -n
fi
php -S 127.0.0.1:9101 -t "$cms" >"$cms/tmp/http.log" 2>&1 &
pid=$!
trap 'kill "$pid" 2>/dev/null || true' EXIT
sleep 1
kill -0 "$pid"
if [[ ${2:-} == --updates ]]; then
    python3 tests/updates.py
    exit 0
elif [[ ${2:-} == --sef ]]; then
    python3 tests/sef.py
    exit 0
fi
for engine in ${JT_BROWSERS:-chromium}; do
    JT_BROWSER="$engine" python3 tests/browser.py
done
python3 tests/conflict.py
python3 tests/gallery.py
python3 tests/links.py
python3 tests/quotes.py
python3 tests/dashboard.py
python3 tests/support.py
bash tests/recovery.sh "$cms"
