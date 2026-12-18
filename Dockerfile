# syntax=docker/dockerfile:1
FROM composer:2@sha256:5b2137f112f939a92788ceb5e55f54859d9dbf467a44037cf7760bdda949f365 AS composer

FROM php:8.6.0-apache-trixie@sha256:17e914da4f48db2a395f3a9e69206cd311b2d8dfdebc802477a31a69a246ecff AS runtime
RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends ca-certificates curl unzip fonts-dejavu-core \
        libmagickwand-dev libonig-dev libzip-dev libxml2-dev; \
    php --ri SimpleXML; \
    TERM=xterm docker-php-ext-install -j2 bcmath exif ftp mbstring pdo_mysql zip

# PHP 8.6 removed the Zend XtOffsetOf alias for the standard C offsetof macro.
RUN set -eux; \
    mkdir -p /usr/src/php/ext/imagick; \
    curl -fsSL https://pecl.php.net/get/imagick-3.8.1.tgz -o /tmp/imagick.tgz; \
    echo '3a3587c0a524c17d0dad9673a160b90cd776e836838474e173b549ed864352ee  /tmp/imagick.tgz' | sha256sum -c -; \
    tar -xzf /tmp/imagick.tgz -C /usr/src/php/ext/imagick --strip-components=1 imagick-3.8.1; \
    rm /tmp/imagick.tgz; \
    sed -i s/XtOffsetOf/offsetof/g /usr/src/php/ext/imagick/imagick.c /usr/src/php/ext/imagick/php_imagick_defs.h; \
    TERM=xterm docker-php-ext-install -j2 imagick; \
    a2enmod rewrite headers; \
    rm -rf /var/lib/apt/lists/*
COPY --from=composer /usr/bin/composer /usr/local/bin/composer
WORKDIR /var/www/html

FROM runtime AS dependencies
COPY composer.json composer.lock ./
RUN composer install --no-interaction --no-progress --prefer-dist --no-dev --no-scripts --optimize-autoloader

FROM runtime AS test-dependencies
COPY composer.json composer.lock ./
RUN composer install --no-interaction --no-progress --prefer-dist --no-scripts --no-autoloader

FROM runtime AS source
COPY artisan .env.example ./
COPY app/ ./app/
COPY bootstrap/ ./bootstrap/
COPY config/ ./config/
COPY database/factories/ ./database/factories/
COPY database/migrations/ ./database/migrations/
COPY database/seeders/ ./database/seeders/
COPY lang/ ./lang/
COPY resources/views/ ./resources/views/
COPY routes/ ./routes/
COPY public/css/ ./public/css/
COPY public/fonts/ ./public/fonts/
COPY public/js/ ./public/js/
COPY public/favicon.ico public/index.php public/mix-manifest.json public/robots.txt public/NOTICE.txt ./public/
COPY LICENSE ./

FROM source AS tests
COPY --from=test-dependencies /var/www/html/vendor ./vendor
COPY composer.json composer.lock ./
COPY phpunit.xml ./
COPY tests/ ./tests/
COPY docker/imagemagick-policy.xml /etc/ImageMagick-7/policy.xml
RUN composer dump-autoload --no-interaction --no-scripts \
    && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs storage/app/uploads
CMD ["vendor/bin/phpunit"]

FROM source AS app
COPY --from=dependencies /var/www/html/vendor ./vendor
COPY composer.json composer.lock ./
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/vanillaimage.ini
COPY docker/imagemagick-policy.xml /etc/ImageMagick-7/policy.xml
COPY --chmod=0755 docker/entrypoint.sh /usr/local/bin/vanillaimage-entrypoint
RUN php artisan package:discover --no-interaction \
    && ln -s /data/config/.env .env \
    && ln -s /data/config/installed.lock installed.lock
ENV VANILLAIMAGE_CONTAINER=1
LABEL org.opencontainers.image.title="VanillaImage" \
      org.opencontainers.image.source="https://github.com/Lorikein12138/VanillaImage" \
      org.opencontainers.image.licenses="GPL-3.0-only"
ENTRYPOINT ["vanillaimage-entrypoint"]
CMD ["apache2-foreground"]
