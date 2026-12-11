FROM mariadb:11.4@sha256:221c31c85c2243416cd7067326bc803694243bcf1d1edd3e655bee3e3124a476 AS db
RUN apt-get update && DEBIAN_FRONTEND=noninteractive apt-get -y upgrade \
    && rm -rf /var/lib/apt/lists/* \
    && rm /usr/local/bin/gosu
# The project uses a named data volume owned by mysql, including on first install.
USER mysql

FROM wordpress:php8.3-fpm-alpine@sha256:c1d63e0e720c5713fac5370c3fe576406724a4e1d67b7029b65993e080a142cb AS wordpress
# Keep the UID/GID of existing uploads and WP-CLI when moving from Debian.
RUN apk --no-cache upgrade \
    && sed -i 's/^www-data:x:82:82:/www-data:x:33:33:/' /etc/passwd \
    && sed -i 's/^www-data:x:82:/www-data:x:33:/' /etc/group \
    && test "$(id -u www-data):$(id -g www-data)" = 33:33 \
    && chown www-data:www-data /var/www/html

FROM wordpress:cli-php8.3@sha256:a952446de3c7cd9401d75a89c4e73f7123f500d9a3a981a9b72a936b8c390737 AS cli
USER root
RUN apk --no-cache upgrade
USER www-data

FROM nginx:stable-alpine@sha256:8eb04fe3b385090e9aa02961f77398ad09b6bf33ab07f6669a5bb7acce22c0d3 AS web
RUN apk --no-cache upgrade

FROM axllent/mailpit:v1.34.1@sha256:1c0beb8db617aa61841cfcbb166529a6c246f606059038e3b0bf08d609fbfb3d AS mailpit
RUN apk --no-cache upgrade
