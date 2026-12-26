#!/usr/bin/env bash
# ./deploy/scripts/rollback.sh — укажите в .env.production предыдущий RELEASE, совместимый с текущей схемой.
set -euo pipefail
source "$(dirname "$0")/common.sh"
log_info "Возврат предыдущих образов PHP и Nginx"
prepare
start_release
log_success "Образы переключены"
