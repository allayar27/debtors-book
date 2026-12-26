#!/usr/bin/env bash
# ./deploy/scripts/backup.sh — выгрузка MySQL и публичных файлов. Для согласованной копии остановите запись.
set -euo pipefail
source "$(dirname "$0")/common.sh"
project=$(compose config | awk '/^name: / {print $2}')
[[ "$project" =~ ^[a-z0-9][a-z0-9_-]*$ ]]
directory="backups/$project"
mkdir -p "$directory"
backup=$(mktemp -d "$directory/$(date -u +%Y%m%dT%H%M%SZ)-XXXXXXXX")
log_info "Резервная копия в $backup"
compose exec -T db sh -ec '
    MYSQL_PWD="$MYSQL_PASSWORD" mysqldump --single-transaction --quick --no-tablespaces \
        --set-gtid-purged=OFF -u"$MYSQL_USER" "$MYSQL_DATABASE"
' | gzip > "$backup/database.sql.gz"
compose run --rm --no-deps -T app tar -C storage/app/public -czf - . > "$backup/uploads.tar.gz"
gzip -t "$backup/database.sql.gz"
tar -tzf "$backup/uploads.tar.gz" >/dev/null
touch "$backup/complete"
find "$directory" -mindepth 2 -maxdepth 2 -type f -name complete -mtime +30 | while read -r marker; do
    old=${marker%/*}
    rm -f "$old/database.sql.gz" "$old/uploads.tar.gz" "$marker"
    rmdir "$old"
done
log_success "Копия проверена"
