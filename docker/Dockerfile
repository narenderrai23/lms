# The production image, built by Dokploy on every deploy
# (docker-compose.prod.yml). The code, vendor/ and public/build are baked in;
# nothing is mounted from a checkout.

# The frontend, built in a throwaway stage so Node never reaches the final
# image. Same major version as .nvmrc.
FROM node:25-slim AS assets

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

# What vite.config.js reads: its entry points are under resources/, and the
# Vue components import from Modules/.
COPY vite.config.js ./
COPY resources resources
COPY Modules Modules
RUN npm run build


# FrankenPHP (Caddy with PHP built in): one process serves HTTP on :80 and runs
# PHP, with no nginx or php-fpm beside it. PHP 8.4, as composer.json asks for.
FROM dunglas/frankenphp:1.13-php8.4-trixie

WORKDIR /var/www/html

ENV TZ=UTC

# libcap2-bin is for setcap below; default-mysql-client is what backup:run
# dumps the database with; ghostscript is what Imagick reads PDFs through
# (Modules\Course\Jobs\ConvertPdfToImages).
RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    zip \
    unzip \
    libcap2-bin \
    default-mysql-client \
    ghostscript \
    && rm -rf /var/lib/apt/lists/*

# Debian's MySQL client (MariaDB's) insists on a verified certificate, and the
# mysql service presents a self-signed one: backup:run's mysqldump refused to
# connect. The link is the stack's own Docker network; no TLS on it.
RUN mkdir -p /etc/mysql/conf.d && printf '[client]\nskip-ssl\n' > /etc/mysql/conf.d/no-tls.cnf

# PHP extensions, through the image's install-php-extensions. mbstring,
# sodium and OPcache are already built in. Redis needs none: the app uses
# predis (REDIS_CLIENT=predis).
RUN install-php-extensions \
    pdo_mysql \
    exif \
    pcntl \
    bcmath \
    gd \
    intl \
    zip \
    imagick

# Debian's ImageMagick policy refuses PDFs; the flipbook conversion reads them.
RUN for policy in /etc/ImageMagick-*/policy.xml; do \
        [ -f "$policy" ] || continue; \
        sed -i 's#rights="none" pattern="PDF"#rights="read|write" pattern="PDF"#' "$policy"; \
    done

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY docker/php.ini /usr/local/etc/php/conf.d/custom.ini
COPY docker/frankenphp/Caddyfile /etc/frankenphp/Caddyfile
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
COPY docker/start-web.sh /usr/local/bin/start-web.sh
RUN chmod +x /usr/local/bin/entrypoint.sh /usr/local/bin/start-web.sh

# FrankenPHP runs as www-data: allow it to bind :80, and give it Caddy's data
# and config folders, and a ~/.config of its own (psysh's, for `artisan
# tinker`), which www-data cannot create under the root-owned /var/www.
RUN setcap CAP_NET_BIND_SERVICE=+eip /usr/local/bin/frankenphp \
    && chown -R www-data:www-data /data /config \
    && mkdir -p /var/www/.config && chown www-data:www-data /var/www/.config

ENV COMPOSER_HOME=/tmp/composer

COPY . /var/www/html

# Replaces the public/build committed to git with the one built above, so the
# image always serves assets built from this commit's sources.
RUN rm -rf public/build
COPY --from=assets /app/public/build public/build

# PHP packages without the dev tools. storage/ is left out by .dockerignore, so
# its folders are made here first: artisan (run by composer) writes into them.
# public/storage is the storage:link symlink, made here so nothing has to
# write into the root-owned public/ at start.
RUN mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && composer install --no-dev --optimize-autoloader --no-interaction \
    && rm -rf /tmp/composer \
    && ln -sfn ../storage/app/public public/storage \
    && chown -R www-data:www-data storage bootstrap/cache

EXPOSE 80

# The base image's check asks Caddy's admin API, which is off, and which the
# queue worker and the scheduler (same image, no web server) never run. lms
# gets its own check in docker-compose.prod.yml.
HEALTHCHECK NONE

# Every container of this image, and every `docker exec` into one (Dokploy's
# terminal too), runs as www-data. A root process would leave root-owned logs
# and caches that the app then cannot write, and every page would fail.
USER www-data

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["/usr/local/bin/start-web.sh"]
