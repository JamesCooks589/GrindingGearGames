FROM node:22-alpine AS assets
WORKDIR /build
COPY package.json package-lock.json ./
RUN npm ci
COPY tools tools
COPY styles styles
RUN npm run build

FROM composer:2 AS vendor
WORKDIR /build
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --ignore-platform-reqs
COPY module module
RUN composer dump-autoload --no-dev --optimize --ignore-platform-reqs

FROM php:8.3-fpm AS app
RUN apt-get update && apt-get install -y --no-install-recommends libicu-dev \
    && docker-php-ext-install intl pdo_mysql opcache \
    && pecl install redis-6.2.0 \
    && docker-php-ext-enable redis
COPY docker/php.ini /usr/local/etc/php/conf.d/app.ini
WORKDIR /app
COPY . .
COPY --from=vendor /build/vendor vendor
RUN mkdir -p data/cache data/DoctrineORMModule && chown -R www-data data/cache data/DoctrineORMModule
USER www-data
ENTRYPOINT ["sh", "docker/entrypoint.sh"]
CMD ["php-fpm"]

# Same app, plus the development packages, for running the tests.
FROM vendor AS vendor-dev
RUN composer install --no-scripts --ignore-platform-reqs

FROM app AS test
COPY --from=vendor-dev /build/vendor vendor
ENTRYPOINT []
CMD ["php", "vendor/bin/phpunit", "--do-not-cache-result"]

FROM nginx:1.28-alpine AS web
COPY docker/nginx.conf /etc/nginx/conf.d/default.conf
COPY public /app/public
COPY --from=assets /build/public/build /app/public/build
