FROM php:8.4-apache

RUN apt-get update && apt-get install -y --no-install-recommends \
    util-linux mount libjpeg62-turbo-dev libpng-dev libwebp-dev libavif-dev libzip-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp --with-avif \
    && docker-php-ext-install -j2 gd exif zip \
    && a2enmod rewrite headers expires deflate \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html
COPY *.php .htaccess ./
COPY admin/ admin/
COPY assets/ assets/
COPY config/ config/
COPY includes/ includes/
COPY tools/ tools/
COPY data/ /opt/gallery/seed/
COPY uploads/.htaccess /opt/gallery/uploads.htaccess
COPY railway/ /opt/gallery/
RUN ln -s /gallery/uploads uploads \
    && cp /opt/gallery/local.php config/local.php \
    && cp /opt/gallery/gallery.ini "$PHP_INI_DIR/conf.d/gallery.ini" \
    && cp /opt/gallery/apache.conf /etc/apache2/conf-enabled/gallery.conf
CMD ["sh", "/opt/gallery/start.sh"]
