FROM php:8.1-apache
RUN apt-get update && apt-get install -y --no-install-recommends libpq-dev \
    && docker-php-ext-install pdo_pgsql && a2enmod rewrite && rm -rf /var/lib/apt/lists/*
RUN sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf
# ADR-09: el log de acceso de Apache incluye el X-Request-ID (el que llega del nodo CLIENTE
# o el que genera PHP) y la IP real del equipo CLIENTE que reenvía Nginx
RUN echo 'LogFormat "%h cliente=%{X-Real-IP}i %t \"%r\" %>s %b req=%{X-Request-ID}o" gimnasio' \
        > /etc/apache2/conf-available/gimnasio-log.conf \
    && a2enconf gimnasio-log \
    && sed -ri 's!CustomLog (\S+) combined!CustomLog \1 gimnasio!' /etc/apache2/sites-available/000-default.conf
COPY config /var/www/html/config
COPY models /var/www/html/models
COPY controllers /var/www/html/controllers
COPY views /var/www/html/views
COPY public /var/www/html/public
# CS-004: Docker y el balanceo saben si esta réplica puede atender
HEALTHCHECK --interval=10s --timeout=3s --retries=3 \
    CMD php -r 'exit(@file_get_contents("http://127.0.0.1/health.php") === false ? 1 : 0);'
