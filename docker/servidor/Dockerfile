# NODO 2 - SERVIDOR: aplicación PHP (MVC) servida por Apache
FROM php:8.3-apache

# Extensión de PostgreSQL para PDO
RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev \
    && docker-php-ext-install pdo_pgsql \
    && rm -rf /var/lib/apt/lists/*

# El .htaccess del proyecto usa mod_rewrite
RUN a2enmod rewrite

# Solo public/ es accesible por web; config, models, controllers y views quedan fuera del DocumentRoot
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

WORKDIR /var/www/html
COPY config ./config
COPY models ./models
COPY controllers ./controllers
COPY views ./views
COPY public ./public

RUN chown -R www-data:www-data /var/www/html
EXPOSE 80
