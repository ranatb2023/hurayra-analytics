#!/usr/bin/env bash
# Runs on the server after each Plesk Git deploy (Plesk > Git > Repository
# settings > "Additional deployment actions": `bash deploy/post-deploy.sh`).
# Keep server-side deploy steps here, in git, rather than in the Plesk UI.
set -euo pipefail

cd "$(dirname "$0")/.."
PHP="${PHP_BIN:-/opt/plesk/php/8.4/bin/php}"

# Apply new migrations. --force because APP_ENV=production asks to confirm.
# A migration that needs data backfilled from WooCommerce sets
# full_sync_requested, and the next scheduled woo:sync does the full read.
"$PHP" artisan migrate --force --no-interaction

# Drop cached config/routes/views so the new code is what runs.
"$PHP" artisan optimize:clear
