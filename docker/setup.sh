#!/bin/sh
# Start the local WordPress site. Credentials are in the untracked .env file.
set -eu
cd "$(dirname "$0")/.."

if [ ! -x node_modules/.bin/vite ]; then
  npm ci
fi
npm run build:wp

if [ ! -f .env ]; then
  (
    umask 077
    sed -e "s/^DB_PASSWORD=.*/DB_PASSWORD=$(openssl rand -hex 24)/" \
        -e "s/^WP_ADMIN_PASSWORD=.*/WP_ADMIN_PASSWORD=$(openssl rand -hex 24)/" \
        .env.example > .env
  )
fi

docker compose up -d --wait db wordpress mailpit
docker compose run --rm -T --entrypoint sh --env-from-file .env cli -s < docker/install-wordpress.sh
