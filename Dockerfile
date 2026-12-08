# syntax=docker/dockerfile:1
# QueryBI AI — imagen única (Nginx + PHP-FPM) lista para Railway y para Docker Compose.
FROM php:8.3-fpm-bookworm

RUN apt-get update && apt-get install -y --no-install-recommends \
    git unzip nginx libzip-dev libonig-dev \
    && rm -f /etc/nginx/sites-enabled/default /etc/nginx/conf.d/default.conf \
    && docker-php-ext-install pdo_mysql mbstring zip bcmath opcache \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html

# Esqueleto de Laravel 12 + código propio de QueryBI superpuesto encima.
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
# La plantilla de Nginx se copia fuera de conf.d: el entrypoint la genera en cada arranque (puerto dinámico).
COPY docker/nginx/default.conf /etc/nginx/templates/default.conf.template
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh

# sed: por si el archivo llegó con finales de línea de Windows (CRLF), que rompen el script en Linux.
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh /etc/nginx/templates/default.conf.template \
    && chmod +x /usr/local/bin/entrypoint.sh \
    && composer dump-autoload --optimize \
    && chown -R www-data:www-data storage bootstrap/cache

EXPOSE 80

ENTRYPOINT ["entrypoint.sh"]
CMD ["sh", "-c", "php-fpm -D && exec nginx -g 'daemon off;'"]
