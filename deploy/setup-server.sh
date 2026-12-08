#!/usr/bin/env bash
# setup-server.sh — one-shot Ubuntu/Debian production bring-up for APS Dream Home.
#
# Run from the project root on a FRESH VPS (as root or with sudo):
#   bash deploy/setup-server.sh            # install packages + composer deps + DB migrations
#   bash deploy/setup-server.sh --cron     # also register the nightly master cron
#
# What it does:
#   1. apt-installs PHP extensions this app needs + tesseract OCR + poppler (PDF OCR later)
#   2. composer install (production, no dev deps)
#   3. php scripts/setup_production.php --yes  (audited idempotent migrations + checks)
# It never touches .env secrets and never drops data. Re-running is safe.
set -euo pipefail

cd "$(dirname "$0")/.."
ROOT="$(pwd)"

echo "== [1/4] System packages (PHP ext + OCR) =="
sudo apt-get update -y
sudo apt-get install -y \
  php-cli php-mysql php-mbstring php-gd php-curl php-xml php-zip php-intl \
  unzip tesseract-ocr tesseract-ocr-hin poppler-utils

echo "== [2/4] Composer dependencies =="
if ! command -v composer >/dev/null 2>&1; then
  php -r "copy('https://getcomposer.org/installer', '/tmp/composer-setup.php');"
  php /tmp/composer-setup.php --install-dir=/usr/local/bin --filename=composer
  rm -f /tmp/composer-setup.php
fi
composer install --no-dev --optimize-autoloader --no-interaction

echo "== [3/4] App setup (storage dirs + audited migrations) =="
php scripts/setup_production.php --yes

echo "== [4/4] Cron =="
CRON_LINE="15 2 * * * php $ROOT/scripts/run_all_crons.php >> $ROOT/storage/logs/master_cron_wrapper.log 2>&1"
if [[ "${1:-}" == "--cron" ]]; then
  if crontab -l 2>/dev/null | grep -Fq "run_all_crons.php"; then
    echo "cron already registered"
  else
    (crontab -l 2>/dev/null; echo "$CRON_LINE") | crontab -
    echo "cron registered: $CRON_LINE"
  fi
else
  echo "cron NOT registered (re-run with --cron, or add manually):"
  echo "  $CRON_LINE"
fi

echo ""
echo "Done. Remaining manual steps:"
echo "  - Create .env (DB creds, APP_ENV=production, BASE_URL=https://your-domain)"
echo "  - Import the database dump, then re-run: php scripts/setup_production.php --yes"
echo "  - Point the web server docroot at $ROOT/public and install HTTPS"
echo "  - Upload Play Console SHA-256 into public/.well-known/assetlinks.json"
