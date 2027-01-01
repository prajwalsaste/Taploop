# syntax=docker/dockerfile:1

FROM php:8.4-fpm-alpine AS php-base

WORKDIR /var/www/html

RUN apk add --no-cache \
        nginx \
        gettext \
        libpng \
        libjpeg-turbo \
        freetype \
        libwebp \
        icu-libs \
        libzip \
        oniguruma \
        mariadb-client \
    && apk add --no-cache --virtual .build-deps \
        $PHPIZE_DEPS \
        libpng-dev \
        libjpeg-turbo-dev \
        freetype-dev \
        libwebp-dev \
        icu-dev \
        libzip-dev \
        oniguruma-dev \
        linux-headers \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_mysql \
        mbstring \
        gd \
        intl \
        zip \
        bcmath \
        pcntl \
        exif \
        opcache \
    && apk del .build-deps \
    && mkdir -p /etc/nginx/templates /etc/nginx/http.d /run/nginx \
    && sed -i -E 's/^user\s+[^;]+;/user www-data;/' /etc/nginx/nginx.conf

FROM php-base AS vendor

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./

RUN composer install \
    --no-dev \
    --prefer-dist \
    --no-interaction \
    --no-progress \
    --no-scripts \
    --optimize-autoloader

FROM node:22-alpine AS assets

WORKDIR /app
ENV NODE_OPTIONS="--max-old-space-size=384"

COPY package.json package-lock.json vite.config.js ./
RUN npm ci --include=dev --no-audit --no-fund --maxsockets=4

COPY resources ./resources
COPY --from=vendor /var/www/html/vendor/laravel/framework/src/Illuminate/Pagination ./vendor/laravel/framework/src/Illuminate/Pagination
RUN npm run build

FROM php-base AS runtime

ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    SESSION_SECURE_COOKIE=true \
    OTP_EMAIL_TRANSPORT=auto \
    TAPLOOP_OTP_DEV_EXPOSE=false \
    TAPLOOP_MEDIA_DISK=public \
    PORT=8080

COPY . .
COPY --from=vendor /var/www/html/vendor ./vendor
COPY --from=assets /app/public/build ./public/build

COPY docker/php.ini /usr/local/etc/php/conf.d/99-taploop.ini
COPY docker/nginx.conf.template /etc/nginx/templates/default.conf.template
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh

RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh \
    && chmod +x /usr/local/bin/entrypoint.sh \
    && mkdir -p storage/app/public/tenants storage/app/private storage/app/backups \
                storage/framework/cache/data storage/framework/sessions \
                storage/framework/views storage/logs bootstrap/cache \
                /tmp/nginx_client_body /var/lib/nginx/tmp/client_body /var/log/nginx /run/nginx \
    && chown -R www-data:www-data storage bootstrap/cache /tmp/nginx_client_body /var/lib/nginx /var/log/nginx /run/nginx

EXPOSE 8080

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
