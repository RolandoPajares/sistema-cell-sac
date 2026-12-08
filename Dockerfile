FROM composer:2 AS composer-deps
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-progress --optimize-autoloader --no-scripts

FROM node:24-alpine AS frontend-build
WORKDIR /app
COPY package.json package-lock.json vite.config.js ./
COPY resources ./resources
COPY public ./public
RUN npm ci --no-audit --no-fund && npm run build

FROM dunglas/frankenphp:1-php8.5-alpine AS runtime
RUN install-php-extensions pdo_mysql mbstring bcmath gd intl zip opcache pcntl exif \
    && apk add --no-cache su-exec
WORKDIR /app
COPY --from=composer-deps /app/vendor ./vendor
COPY --from=frontend-build /app/public/build ./public/build
COPY --chown=www-data:www-data . .
COPY docker/Caddyfile /etc/caddy/Caddyfile
COPY docker/railway-start /usr/local/bin/railway-start
RUN chmod 0755 /usr/local/bin/railway-start \
    && mkdir -p storage/app/public storage/app/private storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache /data /config \
    && chown -R www-data:www-data storage bootstrap/cache /data /config \
    && su-exec www-data php artisan package:discover --ansi
ENV APP_ENV=production APP_DEBUG=false LOG_CHANNEL=stderr XDG_DATA_HOME=/data XDG_CONFIG_HOME=/config
EXPOSE 8080
CMD ["/usr/local/bin/railway-start"]

