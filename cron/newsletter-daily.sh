#!/usr/bin/env bash
set -euo pipefail

APP_DIR="/opt/lampp/htdocs/devracing/code"
PHP_BIN="/opt/lampp/bin/php"
LOG_DIR="$APP_DIR/writable/logs"
NEWSLETTER_TZ="${NEWSLETTER_TZ:-America/Mexico_City}"
NEWSLETTER_WEEKLY_DAY="${NEWSLETTER_WEEKLY_DAY:-7}"
export TZ="$NEWSLETTER_TZ"
DATE_TAG="$(date +%F)"

mkdir -p "$LOG_DIR"
cd "$APP_DIR"

"$PHP_BIN" spark news:collect >> "$LOG_DIR/newsletter-collect-$DATE_TAG.log" 2>&1

if [ "$(date +%u)" -eq "$NEWSLETTER_WEEKLY_DAY" ]; then
  "$PHP_BIN" spark news:compile-weekly >> "$LOG_DIR/newsletter-compile-weekly-$DATE_TAG.log" 2>&1
fi
