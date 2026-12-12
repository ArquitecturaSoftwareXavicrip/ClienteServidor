FROM php:8.1-apache
RUN apt-get update && apt-get install -y --no-install-recommends libpq-dev \
    && docker-php-ext-install pdo_pgsql && a2enmod rewrite && rm -rf /var/lib/apt/lists/*
RUN sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf
COPY config /var/www/html/config
COPY models /var/www/html/models
COPY controllers /var/www/html/controllers
COPY views /var/www/html/views
COPY public /var/www/html/public
