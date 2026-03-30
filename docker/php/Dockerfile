FROM php:8.5-fpm

# set your user name
ARG user=lumen
ARG uid=1000

# Install system dependencies
RUN apt-get update && apt-get install -y \
    git curl unzip zip \
    libpq-dev \
    libzip-dev \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    libonig-dev \
    libxml2-dev \
    libicu-dev \
    supervisor \
    chromium \
    chromium-driver \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-configure intl \
    && docker-php-ext-install \
        pdo_pgsql \
        pdo_mysql \
        mbstring \
        zip \
        exif \
        pcntl \
        bcmath \
        gd \
        intl \
        sockets \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Node.js 20 LTS
RUN curl -fsSL https://deb.nodesource.com/setup_20.x | bash - \
    && apt-get install -y nodejs

# Install Redis extension
RUN pecl install -o -f redis \
    && rm -rf /tmp/pear \
    && docker-php-ext-enable redis

# Get latest Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Create system user (idempotent)
RUN if id -u "$user" >/dev/null 2>&1; then \
        user_home="$(getent passwd "$user" | cut -d: -f6)"; \
    else \
        useradd -G www-data,root -u "$uid" -m -d /home/"$user" "$user"; \
        user_home="/home/$user"; \
    fi \
    && mkdir -p "$user_home/.composer" \
    && chown -R "$user":"$user" "$user_home"

# Set working directory
WORKDIR /var/www

# copiar o projeto inteiro antes do composer
COPY . .

# Ajustar permissões antes do composer
RUN chown -R $user:www-data /var/www \
    && chmod -R 775 storage bootstrap/cache

# Instalar dependências Laravel
RUN composer install \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader \
    --no-dev

# Copy custom PHP config
COPY docker/php/custom.ini /usr/local/etc/php/conf.d/custom.ini

USER $user
