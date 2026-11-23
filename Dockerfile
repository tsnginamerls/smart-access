FROM php:8.4-fpm-alpine

# System dependencies
RUN apk add --no-cache \
    nginx \
    supervisor \
    curl \
    ca-certificates \
    git \
    nodejs \
    npm \
    libpng-dev \
    libjpeg-turbo-dev \
    freetype-dev \
    libzip-dev \
    oniguruma-dev \
    postgresql-dev \
    icu-dev

# PHP extensions
RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
 && docker-php-ext-install -j$(nproc) \
    pdo pdo_pgsql mbstring zip gd bcmath opcache intl

# PHP production settings
RUN { \
    echo "opcache.enable=1"; \
    echo "opcache.memory_consumption=256"; \
    echo "opcache.interned_strings_buffer=64"; \
    echo "opcache.max_accelerated_files=20000"; \
    echo "opcache.revalidate_freq=0"; \
    echo "opcache.validate_timestamps=0"; \
    echo "realpath_cache_size=4096K"; \
    echo "realpath_cache_ttl=600"; \
} > /usr/local/etc/php/conf.d/opcache.ini \
 && { \
    echo "upload_max_filesize=20M"; \
    echo "post_max_size=60M"; \
    echo "memory_limit=256M"; \
    echo "max_execution_time=60"; \
} > /usr/local/etc/php/conf.d/limits.ini

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Copy application source (includes pre-built public/build assets)
COPY . .

# Remove any local .env so it does not leak into the image
RUN rm -f .env

# Install PHP dependencies (frontend already built locally and committed)
RUN composer install --no-dev --optimize-autoloader --no-interaction

# Permissions
# nginx-client-body and nginx-fastcgi are where nginx spills request/response
# buffers too big to hold in memory (see docker/nginx.conf) — nginx does not
# create these itself, and without them any request body over ~8-16K fails
# with a bare 500 before ever reaching PHP-FPM.
RUN chown -R www-data:www-data /var/www/html \
 && chmod -R 755 /var/www/html/storage \
 && chmod -R 755 /var/www/html/bootstrap/cache \
 && mkdir -p /var/log/nginx /var/log/supervisor /run/nginx \
    /tmp/nginx-client-body /tmp/nginx-fastcgi \
 && chown -R www-data:www-data /tmp/nginx-client-body /tmp/nginx-fastcgi

# Copy runtime config files
COPY docker/nginx.conf /etc/nginx/nginx.conf
COPY docker/supervisord.conf /etc/supervisor/conf.d/supervisord.conf
COPY docker/php-fpm-logging.conf /usr/local/etc/php-fpm.d/zz-logging.conf
COPY docker/php-fpm-pool.conf /usr/local/etc/php-fpm.d/zz-pool.conf
COPY docker/start.sh /start.sh
RUN chmod +x /start.sh

EXPOSE 10000

CMD ["/start.sh"]
