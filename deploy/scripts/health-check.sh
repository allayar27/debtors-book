#!/usr/bin/env bash
# ./deploy/scripts/health-check.sh — проверка Docker, HTTP и подключения к MySQL.
set -euo pipefail
source "$(dirname "$0")/common.sh"
compose ps
for service in db app nginx; do
    id=$(compose ps -q "$service")
    if [[ -z "$id" || $(docker inspect -f '{{.State.Health.Status}}' "$id") != healthy ]]; then
        log_error "$service недоступен"
        exit 1
    fi
done
address=$(compose port nginx 8080)
curl --fail --silent --show-error --max-time 10 "http://$address/" -o /dev/null
compose exec -T app php artisan migrate:status --no-interaction >/dev/null
log_success "HTTP, PHP-FPM и MySQL доступны"
