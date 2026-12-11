#!/bin/sh
# Runs inside the WP-CLI service via setup.sh.
set -eu

if ! wp core is-installed; then
  : "${WP_ADMIN_PASSWORD:?Set a unique administrator password in .env}"
  wp core install \
    --url="http://localhost:${WP_PORT:-8081}" \
    --title='Эмюзиан' --admin_user="$WP_ADMIN_USER" --admin_email="$WP_ADMIN_EMAIL" \
    --admin_password="$WP_ADMIN_PASSWORD" --skip-email
  wp option update blogdescription 'танцы и вокал в Красногорске'
fi

if ! wp language core is-installed ru_RU; then
  wp language core install ru_RU
fi
wp site switch-language ru_RU

if ! wp plugin is-installed carbon-fields; then
  plugin_tmp=$(mktemp -d)
  trap 'rm -rf "$plugin_tmp"' EXIT
  archive="$plugin_tmp/carbon-fields.zip"
  curl --fail --silent --show-error --location --proto '=https' --proto-redir '=https' \
    https://carbonfields.net/zip/v3.6.11/ --output "$archive"
  printf '%s  %s\n' 9318fab722781f466cb86e6ee3abbeff6f50c8651685d4fa6a25bcfecbf02867 "$archive" | sha256sum -c -
  wp plugin install "$archive"
fi
wp plugin activate carbon-fields

# Local SMTP is handled by the Compose-only must-use plugin.
if wp plugin is-active wp-mail-smtp; then
  wp plugin deactivate wp-mail-smtp
fi

if ! wp plugin is-installed wordpress-seo; then
  wp plugin install wordpress-seo --version=29.0
fi
wp plugin activate wordpress-seo

front_id=$(wp option get page_on_front)
if [ "$front_id" = 0 ] || [ -z "$front_id" ]; then
  front_id=$(wp post list --post_type=page --post_status=publish --name=glavnaya --field=ID)
  if [ -z "$front_id" ]; then
    front_id=$(wp post create --post_type=page --post_title='Главная' --post_name=glavnaya --post_status=publish --porcelain)
  fi
  wp option update page_on_front "$front_id"
fi
wp option update show_on_front page
wp option update timezone_string Europe/Moscow
wp theme activate emyuzian
wp emyuzian seed
