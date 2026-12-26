#!/usr/bin/env bash
# ./deploy/scripts/deploy.sh — первая установка на пустую базу.
set -euo pipefail
source "$(dirname "$0")/common.sh"
log_info "Проверка образов и настроек"
prepare
compose up -d --wait --wait-timeout 120 db
compose exec -T db sh -ec '
    tables=$(MYSQL_PWD="$MYSQL_PASSWORD" mysql -u"$MYSQL_USER" "$MYSQL_DATABASE" -Nse "SHOW TABLES")
    test -z "$tables" || { echo "База уже содержит таблицы. Используйте update.sh." >&2; exit 1; }
'
compose run --rm --no-deps -T app php artisan migrate --force --no-interaction
compose run --rm --no-deps -T app php artisan ledger:check
start_release
log_success "Установка завершена"
