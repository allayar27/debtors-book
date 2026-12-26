#!/usr/bin/env bash
# Общие функции для production-скриптов. Подключается через source.
set -euo pipefail
umask 077
PROJECT_ROOT=$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)
cd "$PROJECT_ROOT"

log_info() { printf '\033[36m%s\033[0m\n' "$*" >&2; }
log_success() { printf '\033[32m%s\033[0m\n' "$*" >&2; }
log_error() { printf '\033[31m%s\033[0m\n' "$*" >&2; }
trap 'log_error "Ошибка в ${BASH_SOURCE[0]} на строке $LINENO"' ERR

compose() {
    docker compose --env-file .env.production -f compose.yaml -f compose.production.yml "$@"
}

prepare() {
    compose config --quiet
    if compose config --images | grep -qE '[:-]latest$'; then
        log_error "Укажите фиксированную версию RELEASE"
        return 1
    fi
    log_info "[FIX] Загрузка образов $(compose config --images | paste -sd ' ' -)"
    compose pull --policy missing app nginx db || {
        log_error "[FIX] Ошибка загрузки образов. Проверьте доступ к репозиторию и теги."
        return 1
    }
    log_success "[FIX] Образы доступны"
    compose run --rm --no-deps -T app php -r '
        $key = getenv("APP_KEY");
        if (!str_starts_with($key, "base64:") || strlen(base64_decode(substr($key, 7), true)) !== 32
            || !str_starts_with(getenv("APP_URL"), "https://")
            || getenv("DB_PASSWORD") === "local-development-only") {
            fwrite(STDERR, "Проверьте APP_KEY, APP_URL и DB_PASSWORD.\n");
            exit(1);
        }
        require "vendor/autoload.php";
        $app = require "bootstrap/app.php";
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        $app->make("encrypter");
    '
}

start_release() {
    compose up -d --wait --wait-timeout 120 --no-build app nginx
    deploy/scripts/health-check.sh
}
