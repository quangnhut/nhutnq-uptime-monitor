# One image for every role: web, Horizon, scheduler, Reverb and migrations.

FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
# The final image has the PHP extensions that this one lacks.
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-progress --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --no-dev --no-scripts --classmap-authoritative --ignore-platform-reqs

FROM node:24-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json .npmrc ./
RUN npm ci --ignore-scripts
COPY . .
# Tailwind also reads the pagination views inside vendor.
COPY --from=vendor /app/vendor ./vendor
RUN npm run build

# Keep the PHP version the same in compose.yaml and .github/workflows/tests.yml.
FROM dunglas/frankenphp:1-php8.3 AS app
WORKDIR /app
RUN install-php-extensions intl opcache pcntl pdo_pgsql redis
COPY docker/production/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/production/Caddyfile /etc/frankenphp/Caddyfile
COPY docker/production/entrypoint.sh /usr/local/bin/app-entrypoint
COPY --from=vendor /app ./
COPY --from=assets /app/public/build ./public/build
RUN chmod +x /usr/local/bin/app-entrypoint \
    && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache /data/caddy /config/caddy \
    && setcap CAP_NET_BIND_SERVICE=+eip /usr/local/bin/frankenphp
USER www-data
ENTRYPOINT ["app-entrypoint"]
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]
