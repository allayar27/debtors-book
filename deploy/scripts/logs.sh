#!/usr/bin/env bash
# ./deploy/scripts/logs.sh [app|nginx|db]
set -euo pipefail
source "$(dirname "$0")/common.sh"
compose logs --tail=100 --follow "$@"
