
# syntax=docker/dockerfile:1
FROM php:8.3-fpm-bookworm AS app


RUN apt-get update && apt-get install -y --no-install-recommends \
    git unzip nginx libzip-dev libonig-dev \
    && rm -f /etc/nginx/sites-enabled/default \
    && docker-php-ext-install pdo_mysql mbstring zip bcmath opcache \
    && rm -rf /var/lib/apt/lists/*


COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html

RUN composer create-project laravel/laravel:^12.0 /tmp/laravel --prefer-dist --no-interaction \
    && cp -a /tmp/laravel/. /var/www/html/ \
    && rm -rf /tmp/laravel \
    && rm -f .env

COPY app/ ./app/
COPY bootstrap/app.php ./bootstrap/app.php
COPY config/querybi.php ./config/querybi.php
COPY config/session.php ./config/session.php
COPY database/ ./database/
COPY lang/ ./lang/
COPY resources/views/ ./resources/views/
COPY routes/ ./routes/
COPY public/css/ ./public/css/
COPY public/js/ ./public/js/
COPY tests/ ./tests/

COPY docker/php.ini /usr/local/etc/php/conf.d/zz-querybi.ini
COPY docker/php-fpm.conf /usr/local/etc/php-fpm.d/zz-querybi.conf
COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh

RUN chmod +x /usr/local/bin/entrypoint.sh \
    && composer dump-autoload --optimize \
    && chown -R www-data:www-data storage bootstrap/cache

ENTRYPOINT ["entrypoint.sh"]
CMD ["sh", "-c", "php-fpm -D && nginx -g 'daemon off;'"]
