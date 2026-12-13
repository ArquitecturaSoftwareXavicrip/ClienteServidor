# Imagen del SERVIDOR PHP para el Sistema de Gestión de Gimnasio (MVC)
FROM php:8.1-cli

# Instalar librerías de PostgreSQL y habilitar extensiones PDO
RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev \
    && docker-php-ext-install pdo pdo_pgsql \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html

COPY . /var/www/html

EXPOSE 8000

CMD ["php", "-S", "0.0.0.0:8000", "-t", "/var/www/html/public"]
