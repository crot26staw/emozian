#!/bin/sh
# Runs inside the WP-CLI service via setup.sh.
set -eu

if ! wp core is-installed; then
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
  wp plugin install https://carbonfields.net/zip/v3.6.11/
fi
wp plugin activate carbon-fields

if ! wp plugin is-installed wp-mail-smtp; then
  wp plugin install wp-mail-smtp --version=4.10.5
fi
wp plugin activate wp-mail-smtp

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
