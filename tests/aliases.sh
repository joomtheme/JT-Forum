#!/usr/bin/env bash
# Called only on the dedicated 1.1.2 upgrade fixture from site.sh.
set -euo pipefail
cms=${1:?}
[[ ${PGDATABASE:?} == jtqa* ]]
psql -X -v ON_ERROR_STOP=1 <<'SQL'
INSERT INTO jt_jtforum_topics (catid,user_id,title,body,created,state)
SELECT 90,9001,'News','Legacy topic',now(),0 FROM generate_series(1,502);
INSERT INTO jt_jtforum_topics (catid,user_id,title,body,created,state)
VALUES (90,9001,'Joomla! Türkiye Forumuna Hoş Geldiniz – Forum Kuralları','Legacy topic',now(),0),
       (90,9001,'ÇĞİÖŞÜ çğıöşü','Legacy topic',now(),0);
SQL
upgrade() {
    php "$cms/cli/joomla.php" extension:install --path="$PWD/dist/pkg_jtforum-preview.zip"
}
snapshot() {
    psql -XAtc "SELECT id,alias FROM jt_jtforum_topics ORDER BY id"
}
upgrade
test "$(psql -XAtc "SELECT count(DISTINCT alias) FROM jt_jtforum_topics WHERE title='News' AND catid=90")" = 502
test "$(psql -XAtc 'SELECT alias FROM jt_jtforum_topics WHERE id=3')" = news-2
test "$(psql -XAtc 'SELECT alias FROM jt_jtforum_topics WHERE id=504')" = news-503
test "$(psql -XAtc 'SELECT alias FROM jt_jtforum_topics WHERE id=505')" = joomla-turkiye-forumuna-hos-geldiniz-forum-kurallari
test "$(psql -XAtc 'SELECT alias FROM jt_jtforum_topics WHERE id=506')" = cgiosu-cgiosu
# Simulate a previously installed preview with an already shared URL.
psql -X -v ON_ERROR_STOP=1 -c "UPDATE jt_jtforum_topics SET alias='tuerkiye---kurallar' WHERE id=505"
before=$(snapshot)
upgrade
test "$(snapshot)" = "$before"
echo 'Alias migration preserved 506 topics and repeated without renumbering'
psql -X -f tests/sef.sql
