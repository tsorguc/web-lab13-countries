FROM php:8.3-apache

# Apache serves public/ and listens on $PORT – Railway and Render tell the container which port to use.
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public \
    PORT=80
RUN sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -i 's/Listen 80/Listen ${PORT}/' /etc/apache2/ports.conf \
    && sed -i 's/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/' /etc/apache2/sites-available/000-default.conf

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
COPY . .
# --no-dev: PHPUnit is not needed on the server, the tests already ran in GitHub Actions
RUN composer install --no-dev --no-interaction --optimize-autoloader
