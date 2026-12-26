#!/usr/bin/env bash
# ./deploy/scripts/update.sh — после смены RELEASE в .env.production.
set -euo pipefail
source "$(dirname "$0")/common.sh"
prepare
log_info "Остановка приложения на время резервного копирования и миграций"
compose stop nginx app
deploy/scripts/backup.sh
compose run --rm --no-deps -T app php artisan ledger:check
compose run --rm --no-deps -T app php artisan migrate --force --no-interaction
compose run --rm --no-deps -T app php artisan ledger:check
start_release
log_success "Обновление завершено"
