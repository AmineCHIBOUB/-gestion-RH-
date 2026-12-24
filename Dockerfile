# Une seule image : l'API Laravel sert aussi l'interface Angular compilée.
FROM node:22-alpine AS interface
WORKDIR /app
COPY frontend/package*.json ./
RUN npm ci --no-audit --no-fund
COPY frontend/ ./
RUN NG_CLI_ANALYTICS=false npx ng build --configuration production --output-path dist/web

FROM composer:2 AS dependances
WORKDIR /app
COPY backend/composer.json backend/composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --ignore-platform-reqs
COPY backend/ ./
RUN composer dump-autoload --no-dev --optimize --no-scripts

FROM php:8.3-apache
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN a2enmod rewrite headers deflate \
 && sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
 && sed -ri 's!AllowOverride None!AllowOverride All!' /etc/apache2/apache2.conf \
 && docker-php-ext-install opcache pdo_mysql \
 && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
 && printf 'upload_max_filesize=10M\npost_max_size=12M\nmemory_limit=192M\nexpose_php=Off\n' > "$PHP_INI_DIR/conf.d/rh.ini"
COPY deploiement/apache.conf /etc/apache2/conf-enabled/rh.conf
COPY --from=dependances --chown=www-data:www-data /app /var/www/html
COPY --from=interface --chown=www-data:www-data /app/dist/web/browser/ /var/www/html/public/
COPY deploiement/demarrer.sh /usr/local/bin/demarrer
RUN chmod +x /usr/local/bin/demarrer
EXPOSE 10000
CMD ["demarrer"]
