#!/usr/bin/env bash
# Disposable PostgreSQL fixture only. Restore into a new database and directory.
set -euo pipefail
cms=$(realpath "${1:?Joomla root}")
[[ ${PGDATABASE:?} == jtqa* ]]
backup=$(mktemp -d)
files="$(dirname "$cms")/jtforum-private-$(printf %s "$cms" | sha256sum | cut -c1-24)"
test -d "$files"
pg_dump -Fc -f "$backup/database.dump"
tar -C "$files" -cf "$backup/private.tar" .
target="jtqa_restore_$$"
createdb "$target"
pg_restore -e -d "$target" "$backup/database.dump"
mkdir "$backup/files"
tar -xf "$backup/private.tar" -C "$backup/files"
for table in categories assets users extensions jtforum_topics jtforum_posts jtforum_subscriptions jtforum_attachments; do
    query="SELECT row_to_json(t)::text FROM jt_$table t ORDER BY 1"
    psql -XAt -v ON_ERROR_STOP=1 -c "$query" >"$backup/original"
    psql -XAt -v ON_ERROR_STOP=1 -d "$target" -c "$query" >"$backup/restored"
    cmp "$backup/original" "$backup/restored"
done
psql -XAt -d "$target" -c "SELECT digest || '  ' || storage_key FROM jt_jtforum_attachments WHERE storage_key <> ''" |
    (cd "$backup/files"; sha256sum -c -)
echo "Verified disposable restore in $target and $backup"
