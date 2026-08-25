# syntax=docker/dockerfile:1

FROM serversideup/php:8.3-fpm-nginx AS builder

USER root
WORKDIR /var/www/html

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts

COPY . .

RUN composer dump-autoload --no-dev --optimize

# ---- Runtime image ----
FROM serversideup/php:8.3-fpm-nginx

USER root

COPY --from=builder --chown=www-data:www-data /var/www/html /var/www/html

USER www-data

EXPOSE 8080
