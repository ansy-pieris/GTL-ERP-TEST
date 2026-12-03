# PHP application base
FROM php:8.4-apache AS php-base

RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libicu-dev \
    libonig-dev \
    libzip-dev \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        pdo_mysql \
        mbstring \
        bcmath \
        exif \
        pcntl \
        gd \
        zip \
        intl \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html


# Install Laravel dependencies
FROM php-base AS dependencies

COPY . .

RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader

# Build frontend assets
FROM node:22-alpine AS assets

WORKDIR /app

COPY . .
COPY --from=dependencies /var/www/html/vendor ./vendor

RUN npm ci && npm run build

# Final application image
FROM php-base AS runtime

COPY . .
COPY --from=dependencies /var/www/html/vendor ./vendor
COPY --from=assets /app/public/build ./public/build

# Add TiDB Cloud SSL certificate
COPY certs/isrgrootx1.pem ./certs/isrgrootx1.pem

# Publish Filament CSS and JavaScript assets
RUN php artisan filament:assets

# Configure Apache to serve Laravel's public directory
RUN sed -i 's|/var/www/html|/var/www/html/public|g' \
        /etc/apache2/sites-available/000-default.conf \
    && sed -i 's|Listen 80|Listen 10000|' /etc/apache2/ports.conf \
    && sed -i 's|<VirtualHost \*:80>|<VirtualHost *:10000>|' \
        /etc/apache2/sites-available/000-default.conf \
    && printf '<Directory /var/www/html/public>\n    AllowOverride All\n    Require all granted\n</Directory>\n' \
        >> /etc/apache2/apache2.conf \
    && a2enmod rewrite headers \
    && chown -R www-data:www-data storage bootstrap/cache

EXPOSE 10000

CMD ["apache2-foreground"]