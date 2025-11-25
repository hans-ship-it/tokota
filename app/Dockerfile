# Build stage dengan Composer pre-installed
FROM composer:2.8 AS composer

WORKDIR /app

COPY composer.json ./
# Install tanpa composer.lock
RUN composer install --no-dev --optimize-autoloader --no-scripts --ignore-platform-reqs

# Production stage
FROM php:8.2-fpm-alpine

# Install system dependencies dan extensions
RUN apk add --no-cache \
    libpng-dev \
    libjpeg-turbo-dev \
    freetype-dev \
    libzip-dev \
    libpng \
    libjpeg-turbo \
    freetype \
    libzip \
    ghostscript \
    $PHPIZE_DEPS

# Install PHP extensions
RUN docker-php-ext-configure gd --with-freetype --with-jpeg
RUN docker-php-ext-install \
    pdo_mysql \
    gd \
    zip

# Copy composer dependencies from build stage
COPY --from=composer /app/vendor /var/www/html/vendor

# Set working directory
WORKDIR /var/www/html

# Copy application code
COPY . .

# Create necessary directories
RUN mkdir -p invoices logs && \
    chown -R www-data:www-data /var/www/html && \
    chmod -R 755 /var/www/html

EXPOSE 9000

CMD ["php-fpm"]