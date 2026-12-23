FROM --platform=linux/amd64 php:7.4-apache

LABEL maintainer="Compass Bank Development Team"

RUN apt-get update && apt-get install -y \
    git \
    curl \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    libzip-dev \
    zip \
    unzip \
    wget \
    libaio1 \
    libfreetype6-dev \
    libjpeg62-turbo-dev \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd zip

RUN mkdir -p /opt/oracle
WORKDIR /opt/oracle

RUN wget https://download.oracle.com/otn_software/linux/instantclient/219000/instantclient-basic-linux.x64-21.9.0.0.0dbru.zip && \
    wget https://download.oracle.com/otn_software/linux/instantclient/219000/instantclient-sdk-linux.x64-21.9.0.0.0dbru.zip && \
    unzip instantclient-basic-linux.x64-21.9.0.0.0dbru.zip && \
    unzip instantclient-sdk-linux.x64-21.9.0.0.0dbru.zip && \
    rm -f instantclient-basic-linux.x64-21.9.0.0.0dbru.zip instantclient-sdk-linux.x64-21.9.0.0.0dbru.zip

ENV LD_LIBRARY_PATH=/opt/oracle/instantclient_21_9:$LD_LIBRARY_PATH
ENV PATH=/opt/oracle/instantclient_21_9:$PATH
ENV ORACLE_HOME=/opt/oracle/instantclient_21_9

RUN echo /opt/oracle/instantclient_21_9 > /etc/ld.so.conf.d/oracle-instantclient.conf && \
    ldconfig

RUN echo "instantclient,/opt/oracle/instantclient_21_9" | pecl install oci8-2.2.0 && \
    docker-php-ext-enable oci8

COPY --from=composer:1 /usr/bin/composer /usr/bin/composer

RUN a2enmod rewrite headers
RUN sed -i 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf
RUN sed -i '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf

WORKDIR /var/www/html

COPY composer.json ./

COPY composer.lock* ./

RUN composer install --no-dev --no-scripts --no-autoloader --ignore-platform-reqs --no-interaction 2>/dev/null || \
    composer update --no-dev --no-scripts --no-autoloader --ignore-platform-reqs --no-interaction

COPY . /var/www/html

RUN composer dump-autoload --optimize --no-dev

RUN sed -i '/get_magic_quotes_runtime/,+1d' /var/www/html/vendor/codedge/laravel-fpdf/src/Fpdf/Fpdf.php

RUN { \
    echo 'upload_max_filesize=12M'; \
    echo 'post_max_size=400M'; \
    echo 'max_file_uploads=30'; \
    echo 'max_execution_time=300'; \
    echo 'max_input_time=300'; \
    echo 'memory_limit=512M'; \
} > /usr/local/etc/php/conf.d/uploads.ini

RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html \
    && chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

EXPOSE 80

CMD ["apache2-foreground"]
