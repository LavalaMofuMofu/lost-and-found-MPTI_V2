FROM php:8.3-apache

# Install system dependencies & PHP extensions (PostgreSQL, SQLite, GD + WebP, ZIP)
RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    unzip \
    libpq-dev \
    libsqlite3-dev \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libwebp-dev \
    libzip-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j$(nproc) pdo pdo_pgsql pdo_sqlite gd zip \
    && rm -rf /var/lib/apt/lists/*

# Increase PHP upload & memory limits (default php:8.3-apache is only 2M!)
RUN { \
    echo "upload_max_filesize=20M"; \
    echo "post_max_size=25M"; \
    echo "memory_limit=256M"; \
    echo "max_execution_time=60"; \
} > /usr/local/etc/php/conf.d/uploads.ini

# Enable Apache mod_rewrite, listen on port 7860 (Hugging Face Spaces default), & point DocumentRoot to public/
RUN a2enmod rewrite
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && sed -i 's/Listen 80/Listen 7860/g' /etc/apache2/ports.conf \
    && sed -i 's/:80/:7860/g' /etc/apache2/sites-available/000-default.conf \
    && chmod -R 777 /var/run/apache2 /var/log/apache2 /var/lock/apache2

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Copy project files
COPY . .

# Install PHP dependencies
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-security-blocking

# Prepare storage, cache, and public/storage permissions (writable by non-root uid 1000 on HF Spaces)
RUN mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache/data storage/logs storage/app/public bootstrap/cache \
    && php artisan storage:link --force || true \
    && chmod -R 777 storage bootstrap/cache public

# Entrypoint script
RUN chmod +x docker/entrypoint.sh

EXPOSE 7860

ENTRYPOINT ["docker/entrypoint.sh"]
