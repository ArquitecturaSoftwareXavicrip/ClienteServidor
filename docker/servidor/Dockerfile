# NODO 2 - SERVIDOR: Apache + PHP (PostgreSQL corre en el mismo nodo, ver docker-compose.yml)
FROM php:8.2-apache

# Extensión PDO para PostgreSQL y cliente psql (para administrar la BD desde este nodo)
RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev postgresql-client \
    && docker-php-ext-install pdo_pgsql \
    && rm -rf /var/lib/apt/lists/*

# DocumentRoot = public/ (config, models, controllers y views quedan fuera del alcance web)
COPY docker/servidor/apache-gimnasio.conf /etc/apache2/sites-available/000-default.conf
RUN a2enmod rewrite headers

# Código de la aplicación del SERVIDOR
COPY --chown=www-data:www-data . /var/www/html

EXPOSE 80
