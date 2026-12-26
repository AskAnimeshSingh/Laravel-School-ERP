#!/usr/bin/env bash
#
# Deploy origin/main to the live server. Run from Git Bash on your own machine:
#
#   bash deploy.sh
#
# Front-end assets are built here and uploaded, because public/build is not in
# git and the server cannot run the Vite build.
#
# DEPLOY_HOST  SSH host or alias (default: pinka-hostinger from ~/.ssh/config)
# DEPLOY_KEY   private key (default: ~/.ssh/pinka_hostinger)

set -euo pipefail

cd "$(dirname "$0")"

host="${DEPLOY_HOST:-pinka-hostinger}"
key="${DEPLOY_KEY:-$HOME/.ssh/pinka_hostinger}"
app_dir="domains/pinkatourandtravels.com/public_html/school"
ssh_command=(ssh -i "$key" -o IdentitiesOnly=yes -o ConnectTimeout=40 "$host")

git fetch origin main

if [ -n "$(git status --porcelain)" ] || [ "$(git rev-parse HEAD)" != "$(git rev-parse origin/main)" ]; then
    echo "Stop: commit, push and check out origin/main first, so the build matches the server code." >&2
    exit 1
fi

npm run build

"${ssh_command[@]}" "cd $app_dir && git pull --ff-only origin main && composer install --no-dev --optimize-autoloader --no-interaction"

tar -czf - public/build | "${ssh_command[@]}" "cd $app_dir && tar -xzf -"

"${ssh_command[@]}" "cd $app_dir && php artisan migrate --force --no-interaction && php artisan optimize:clear"

echo "Deployed $(git rev-parse --short HEAD)."
