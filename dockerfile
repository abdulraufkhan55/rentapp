
FROM php:8.2-apache

# Install PHP dependencies
RUN apt-get update && apt-get install -y \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libzip-dev \
    unzip \
    && docker-php-ext-install \
    mysqli \
    pdo \
    pdo_mysql \
    zip \
    gd \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Enable Apache rewrite module
RUN a2enmod rewrite

# Copy complete rent application
COPY . /var/www/html/

# Set application directory permissions
RUN chown -R www-data:www-data /var/www/html

# Apache port
EXPOSE 80

CMD ["apache2-foreground"]
