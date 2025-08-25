# ----------------------------------------
# Stage 1 — PHP + Composer + Laravel build
# ----------------------------------------
FROM php:8.2-fpm-alpine AS composer_builder

# Install system dependencies and PHP extensions
RUN apk add --no-cache \
    nginx \
    bash \
    curl \
    git \
    nano \
    icu-dev \
    oniguruma-dev \
    libxml2-dev \
    libzip-dev \
    libpng-dev \
    libjpeg-turbo-dev \
    freetype-dev \
    openssl-dev \
    libcurl

# Configure and install PHP extensions
RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
 && docker-php-ext-install \
    pdo \
    pdo_mysql \
    zip \
    intl \
    mbstring \
    xml \
    bcmath \
    exif \
    pcntl \
    gd

# Set working directory
WORKDIR /app

# Copy Composer binary
COPY --from=composer:2.7 /usr/bin/composer /usr/bin/composer

# Copy application files
COPY . .

# Install dependencies (prod only)
RUN composer install --no-dev --optimize-autoloader --no-interaction

# ----------------------------------------
# Stage 2 — Vite asset build (Node)
# ----------------------------------------
FROM node:18 AS node_builder

WORKDIR /app

# Copy full Laravel app from previous stage
COPY --from=composer_builder /app /app

# Install and build frontend assets
RUN npm install && npm run build

# ----------------------------------------
# Stage 3 — Laravel runtime (PHP + Nginx)
# ----------------------------------------
FROM php:8.2-fpm-alpine AS app_runtime

# Install runtime system packages + Nginx
RUN apk add --no-cache \
    nginx \
    bash \
    curl \
    git \
    nano \
    icu-dev \
    oniguruma-dev \
    libxml2-dev \
    libzip-dev \
    libpng-dev \
    libjpeg-turbo-dev \
    freetype-dev \
    openssl-dev \
    libcurl

# Configure PHP-FPM to listen on 127.0.0.1:9000 (not socket)
# and log errors to stderr for CloudWatch compatibility
RUN sed -i 's|^listen = .*|listen = 127.0.0.1:9000|' /usr/local/etc/php-fpm.d/www.conf \
 && sed -i 's|^;*error_log =.*|error_log = /proc/self/fd/2|' /usr/local/etc/php-fpm.d/www.conf

# Install PHP extensions
RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
 && docker-php-ext-install \
    pdo \
    pdo_mysql \
    zip \
    intl \
    mbstring \
    xml \
    bcmath \
    exif \
    pcntl \
    gd

# Set working directory
WORKDIR /var/www

# Copy built application from Node builder
COPY --from=node_builder /app /var/www

# Copy custom Nginx config and entrypoint script
COPY nginx.conf /etc/nginx/nginx.conf
COPY entrypoint.sh /entrypoint.sh
RUN chmod +x /entrypoint.sh

# Expose HTTP port
EXPOSE 80

# Start both FPM and Nginx
CMD ["/entrypoint.sh"]