#!/usr/bin/env bash
# Run only against a new, disposable PostgreSQL database and extracted Joomla.
set -euo pipefail
: "${PGDATABASE:?}" "${PGHOST:?}" "${PGUSER:?}" "${PGPASSWORD:?}"
cms=${1:?Path to extracted Joomla}
test -f "$cms/installation/joomla.php"
test ! -e "$cms/configuration.php"
php "$cms/installation/joomla.php" install -n --site-name=JT --admin-user=Tester \
  --admin-username=jtadmin --admin-password="$(openssl rand -hex 16)" --admin-email=test@example.org \
  --db-type=pgsql --db-host="$PGHOST" --db-user="$PGUSER" --db-name="$PGDATABASE" \
  --db-prefix=jt_ --db-pass="$PGPASSWORD"
version=${2:-1.0.1}
php "$cms/cli/joomla.php" extension:install --path="$PWD/archive/$version/pkg_jtforum-$version.zip"
test "$(psql -Atc "SELECT count(*) FROM jt_extensions WHERE element LIKE '%jtforum%' AND enabled=1")" = 7
psql -v ON_ERROR_STOP=1 <<'SQL'
INSERT INTO jt_categories (id,parent_id,lft,rgt,level,path,extension,title,alias,published,access,language,created_time,modified_time,params,metadata,description)
VALUES (90,1,100,101,1,'legacy','com_jtforum','Legacy','legacy',1,2,'*',now(),now(),'{"forum_tone":"blue"}','{}','');
INSERT INTO jt_assets (parent_id,lft,rgt,level,name,title,rules)
SELECT id,lft+1,lft+2,2,'com_jtforum.category.90','Legacy','{"forum.topic.create":{"2":1}}'
FROM jt_assets WHERE name='com_jtforum';
UPDATE jt_categories SET asset_id=(SELECT id FROM jt_assets WHERE name='com_jtforum.category.90') WHERE id=90;
UPDATE jt_extensions SET enabled=0 WHERE element='jtforum' AND folder='task';
INSERT INTO jt_jtforum_topics (catid,user_id,title,body,created)
SELECT 90,id,'Test','Opening',CURRENT_TIMESTAMP FROM jt_users;
INSERT INTO jt_jtforum_posts (topic_id,user_id,body,created)
SELECT id,user_id,'Yanıt',CURRENT_TIMESTAMP FROM jt_jtforum_topics;
SQL
category_snapshot() {
  psql -XAt -v ON_ERROR_STOP=1 -c 'SELECT c.id,c.access,c.params,c.asset_id,a.rules FROM jt_categories c JOIN jt_assets a ON a.id=c.asset_id WHERE c.id=90'
}
before=$(category_snapshot)
test -n "$before"
php "$cms/cli/joomla.php" extension:install --path="$PWD/dist/pkg_jtforum-preview.zip"
test "$(category_snapshot)" = "$before"
test "$(psql -XAtc "SELECT count(*) FROM jt_jtforum_topics WHERE catid=90 AND support_details IS NULL AND alias='test'")" = 1
php tests/queries.php "$cms"
test "$(psql -Atc "SELECT enabled FROM jt_extensions WHERE element='jtforum' AND folder='task'")" = 0
test "$(psql -Atc "SELECT version_id FROM jt_schemas JOIN jt_extensions USING(extension_id) WHERE element='com_jtforum'")" = 1.3.0
test "$(psql -Atc "SELECT count(*) FROM jt_jtforum_posts p JOIN jt_jtforum_topics t ON p.topic_id=t.id AND p.user_id=t.user_id WHERE p.body='Yanıt'")" = 1
test "$(psql -Atc "SELECT count(*) FROM pg_indexes WHERE indexname='jt_jtforum_notify'")" = 1
package_id=$(psql -Atc "SELECT extension_id FROM jt_extensions WHERE element='pkg_jtforum'")
php "$cms/cli/joomla.php" extension:remove "$package_id" -n || true
test "$(psql -Atc "SELECT count(*) FROM jt_extensions WHERE element LIKE '%jtforum%'")" = 7
test "$(psql -Atc "SELECT count(*) FROM jt_jtforum_posts WHERE body='Yanıt'")" = 1
echo "Uninstall guard preserved package and data"
