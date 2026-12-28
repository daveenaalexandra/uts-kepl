FROM composer:2@sha256:e9b7acaf51666397cca0df2e570b7e1bf01a3bb8154737244025b6e215baaa0e AS composer
FROM php:8.3-fpm-alpine@sha256:2034c02a428d1d63db405617ee61a5c2d8562fbecd4b05782c6324c87f2d2939 AS base
RUN docker-php-ext-install -j2 pdo_mysql
WORKDIR /var/www/html
FROM base AS build
COPY --from=composer /usr/bin/composer /usr/local/bin/composer
RUN apk add --no-cache unzip
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress
COPY . .
RUN mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
 && composer dump-autoload --no-dev --optimize --no-scripts
FROM base AS runtime
COPY --from=build --chown=root:root /var/www/html/ ./
COPY --from=build --chown=www-data:www-data /var/www/html/storage/ ./storage/
COPY --from=build --chown=www-data:www-data /var/www/html/bootstrap/cache/ ./bootstrap/cache/
COPY --chown=root:root docker/entrypoint.sh /usr/local/bin/start-app
RUN sed -i 's/\r$//' /usr/local/bin/start-app \
 && chmod 0555 /usr/local/bin/start-app \
 && chown -R www-data:www-data storage bootstrap/cache \
 && chmod -R u+rwX,go-rwx storage bootstrap/cache
USER www-data
EXPOSE 9000
CMD ["start-app"]
