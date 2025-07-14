# =========================
# 🟢 Stage 1: Build dependencies and Composer install
# =========================
FROM php:8.2-fpm-alpine AS build-stage

# Install build dependencies using apk
RUN apk update && apk add --no-cache \
    libzip-dev zip unzip libpng-dev libjpeg-turbo-dev freetype-dev \
    oniguruma-dev libxml2-dev curl nano bash \
    openssl-dev && \
    # Install PHP extensions
    docker-php-ext-install pdo pdo_mysql mbstring zip exif pcntl bcmath gd 
    

# Copy composer binary from composer image
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Set workdir and copy project files
WORKDIR /app
COPY . .

# Install composer dependencies
RUN composer install --no-interaction --prefer-dist --optimize-autoloader

# Create symlink if needed
RUN cd public && ln -s . public || true


# =========================
# 🟢 Stage 2: Runtime image
# =========================
FROM php:8.2-fpm-alpine

# Install only runtime dependencies using apk (no build tools)
RUN apk update && apk add --no-cache \
    libzip-dev zip unzip \
    libpng-dev libjpeg-turbo-dev freetype-dev oniguruma-dev libxml2-dev \
    bash nano openssl-dev && \
    docker-php-ext-install pdo pdo_mysql mbstring zip exif pcntl bcmath gd && \
    # Manually delete unnecessary build dependencies (curl, git, curl-dev)
    rm -rf /var/cache/apk/*

# =========================
# 🟢 Setup non-root user (qwikpay)
# =========================

# Set workdir
WORKDIR /var/www/html

# Copy composer binary again
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Copy built application from build stage
COPY --from=build-stage /app . 

# Copy entrypoint script
COPY --from=build-stage /app/entrypoint.sh .

# Make entrypoint script executable and create the 'qwikpay' user
RUN chmod +x /var/www/html/entrypoint.sh && \
    addgroup -S qwikpay && adduser -S qwikpay -G qwikpay && \
    chown -R qwikpay:qwikpay /var/www/html && \
    chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

# Expose port
EXPOSE 8000

# =========================
# 🟢 Switch to the non-root user 'qwikpay'
# =========================
USER qwikpay

# Use entrypoint
ENTRYPOINT ["./entrypoint.sh"]
