FROM php:8.3-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev libjpeg62-turbo-dev libpng-dev libonig-dev \
    && docker-php-ext-configure gd --with-jpeg \
    && docker-php-ext-install gd mbstring pdo_pgsql \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf '%s\n' \
        'expose_php=Off' \
        'upload_max_filesize=2M' \
        'post_max_size=3M' \
        'max_file_uploads=1' \
        'session.use_strict_mode=1' \
        'session.cookie_httponly=1' \
        'session.cookie_samesite=Strict' \
        > "$PHP_INI_DIR/conf.d/admissions.ini" \
    && rm -rf /var/lib/apt/lists/*

RUN a2enmod headers

COPY index.php process.php bootstrap.php privacy.php admin.php admin-photo.php \
    delete-application.php health.php cleanup.php script.js style.css /var/www/html/
COPY docker-entrypoint.sh /usr/local/bin/admissions-entrypoint
RUN chmod 755 /usr/local/bin/admissions-entrypoint

EXPOSE 10000
ENTRYPOINT ["/usr/local/bin/admissions-entrypoint"]
CMD ["apache2-foreground"]
