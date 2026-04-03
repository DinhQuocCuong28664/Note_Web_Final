FROM php:8.4-apache
RUN apt-get update && apt-get install -y \
    libonig-dev \
    libzip-dev \
    && docker-php-ext-install mysqli pdo pdo_mysql \
    && docker-php-ext-enable mysqli
RUN apt-get install -y git unzip
RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer
WORKDIR /var/www/html
COPY composer.json ./
RUN composer install --no-interaction --optimize-autoloader || { echo "Composer install failed"; exit 1; }
# Tạo thư mục uploads/avatars và uploads/notes, cấp quyền
RUN mkdir -p /var/www/html/uploads/avatars /var/www/html/uploads/notes \
    && chown -R www-data:www-data /var/www/html/uploads \
    && chmod -R 775 /var/www/html/uploads