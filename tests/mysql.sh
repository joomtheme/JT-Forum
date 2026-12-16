#!/usr/bin/env bash
# A clean GitHub-hosted runner with a local MySQL server and root client defaults.
set -euo pipefail
echo "::notice::PHP $(php -r 'echo PHP_VERSION;') MySQL $(mysql -uroot -NBe 'select version()')"
for version in 1.0.1 1.0.20 1.0.21 1.0.22 1.0.23 1.1.0 1.1.1 1.1.2 1.2.0 fresh; do
  db="jtqa_${version//./}"
  site=$(mktemp -d)
  unzip -q "$1" -d "$site"
  password=$(openssl rand -hex 20)
  mysql -uroot <<SQL
CREATE DATABASE $db;
CREATE USER '$db'@'localhost' IDENTIFIED BY '$password';
GRANT ALL ON $db.* TO '$db'@'localhost';
SQL
  php "$site/installation/joomla.php" install -n --site-name=JT --admin-user=Tester \
    --admin-username=jtadmin --admin-password="$(openssl rand -hex 16)" --admin-email=test@example.org \
    --db-type=mysqli --db-host=localhost --db-user="$db" --db-name="$db" --db-prefix=jt_ --db-pass="$password"
  if [[ "$version" != fresh ]]; then
    php "$site/cli/joomla.php" extension:install --path="$PWD/archive/$version/pkg_jtforum-$version.zip"
    mysql -uroot "$db" <<'SQL'
INSERT INTO jt_jtforum_topics (catid,user_id,title,body,created) SELECT 2,id,'İstanbul','Test',NOW() FROM jt_users;
INSERT INTO jt_jtforum_posts (topic_id,user_id,body,created) SELECT id,user_id,'Yanıt',NOW() FROM jt_jtforum_topics;
SQL
  fi
  php "$site/cli/joomla.php" extension:install --path="$PWD/dist/pkg_jtforum-preview.zip"
  test "$(mysql -uroot "$db" -NBe "SELECT version_id FROM jt_schemas JOIN jt_extensions USING(extension_id) WHERE element='com_jtforum'")" = 1.3.0
  test "$(mysql -uroot "$db" -NBe 'SELECT COUNT(*) FROM jt_jtforum_topics WHERE support_details IS NOT NULL')" = 0
  if [[ "$version" != fresh ]]; then
    test "$(mysql -uroot "$db" -NBe 'SELECT COUNT(*) FROM jt_jtforum_topics WHERE alias IS NOT NULL')" = 1
    php tests/queries.php "$site"
    test "$(mysql -uroot "$db" -NBe 'SELECT body FROM jt_jtforum_posts')" = 'Yanıt'
  fi
done
