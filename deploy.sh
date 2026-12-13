#!/usr/bin/env bash
set -Eeuo pipefail

APP_DIR="${APP_DIR:-$HOME/demo.vsinfosys.in}"

printf '🚀 Starting deployment in %s\n' "$APP_DIR"
cd "$APP_DIR"

# Never let an uncommitted production edit (for example, admin-managed
# redirects in public/.htaccess) get silently overwritten by a pull.
if ! git diff --quiet HEAD --; then
    echo '❌ Deployment stopped: tracked local changes must be reviewed before pulling.' >&2
    git status --short >&2
    echo 'Back up and merge/stash the changes, then rerun this script. No migrations were run.' >&2
    exit 1
fi

echo '📥 Pulling latest code (fast-forward only)...'
git pull --ff-only origin main

if [[ "${RUN_MIGRATIONS:-0}" == "1" ]]; then
    echo '🗄️ Running pending migrations (explicitly enabled)...'
    php artisan migrate --force
else
    echo '⏭️ Skipping migrations. Set RUN_MIGRATIONS=1 to run pending migrations on demand.'
fi

echo '🧹 Clearing cache...'
php artisan cache:clear
php artisan config:clear
php artisan view:clear
php artisan route:clear
php artisan optimize:clear

echo '⚡ Optimizing...'
php artisan config:cache
php artisan view:cache

echo '✅ Deployment complete!'
