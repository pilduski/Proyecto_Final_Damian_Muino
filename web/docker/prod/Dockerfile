# Imagen de PRODUCCIÓN para "Motos para disfrutar".
# PHP 8.4 + Apache, totalmente aislada del PHP 7.4 del VPS.
# El código se monta como volumen en /var/www/html; este contenedor escucha
# en el puerto 8080 y el Apache del host hace de reverse-proxy con HTTPS.
FROM php:8.4-apache

# Extensiones de PHP necesarias para Laravel 11.
RUN apt-get update && apt-get install -y --no-install-recommends \
        git unzip libzip-dev libpng-dev libjpeg-dev libonig-dev libicu-dev \
    && docker-php-ext-configure gd --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql mbstring bcmath zip gd intl exif opcache \
    && rm -rf /var/lib/apt/lists/*

# Composer (para instalar dependencias y ejecutar artisan dentro del contenedor).
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1

# Apache: mod_rewrite + el contenedor escucha en 8091 (el host ya ocupa 80,
# 443, 8080 y 8090).
RUN a2enmod rewrite headers \
    && sed -i 's/Listen 80$/Listen 8091/' /etc/apache2/ports.conf
COPY docker/prod/000-laravel.conf /etc/apache2/sites-available/000-default.conf

# Evita el aviso "Could not reliably determine the server's fully qualified domain name".
RUN echo "ServerName motos.exileware.com" >> /etc/apache2/apache2.conf

WORKDIR /var/www/html

# Producción de PHP (opcache, sin display_errors).
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
