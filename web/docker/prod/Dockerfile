# Producción: PHP 8.4 con Apache, aparte del PHP 7.4 del VPS.
# El código va montado en /var/www/html y el Apache del host hace de proxy con HTTPS.
FROM php:8.4-apache

# Extensiones de PHP para Laravel.
RUN apt-get update && apt-get install -y --no-install-recommends \
        git unzip libzip-dev libpng-dev libjpeg-dev libonig-dev libicu-dev \
    && docker-php-ext-configure gd --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql mbstring bcmath zip gd intl exif opcache \
    && rm -rf /var/lib/apt/lists/*

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1

# mod_rewrite y puerto 8091 (80, 443, 8080 y 8090 ya los usa el host).
RUN a2enmod rewrite headers \
    && sed -i 's/Listen 80$/Listen 8091/' /etc/apache2/ports.conf
COPY docker/prod/000-laravel.conf /etc/apache2/sites-available/000-default.conf

# Quita el aviso de ServerName.
RUN echo "ServerName motos.exileware.com" >> /etc/apache2/apache2.conf

WORKDIR /var/www/html

# php.ini de producción (opcache, sin display_errors).
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
