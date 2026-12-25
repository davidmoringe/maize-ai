FROM php:8.2-fpm

# System dependencies
RUN apt-get update && apt-get install -y \
    git \
    curl \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    libzip-dev \
    unzip \
    zip \
    sqlite3 \
    && docker-php-ext-install pdo pdo_mysql mbstring exif pcntl bcmath gd zip

# Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www

COPY . .

# Install PHP dependencies
RUN composer install --optimize-autoloader --no-dev --no-interaction

# Ensure storage and bootstrap/cache are writable
RUN chmod -R 777 storage bootstrap/cache

# Ensure SQLite DB file exists and is writable
RUN touch database/database.sqlite && chmod 666 database/database.sqlite

# Generate app key (placeholder; override APP_KEY in Render env)
RUN php artisan key:generate --force 2>/dev/null || true

# Run migrations
RUN php artisan migrate --force 2>/dev/null || true

EXPOSE 8000

CMD php artisan serve --host=0.0.0.0 --port=${PORT:-8000}
