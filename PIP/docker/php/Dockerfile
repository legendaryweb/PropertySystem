# Contabo runs PHP 8.3 — keep the local image on the same major so behaviour matches.
FROM php:8.3-fpm AS base

RUN apt-get update && apt-get install -y \
    git curl zip unzip libpq-dev libzip-dev tesseract-ocr poppler-utils \
    && docker-php-ext-install pdo pdo_pgsql zip bcmath \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["php-fpm"]

# ---- dev (coverage) -------------------------------------------------------
# Adds pcov for the coverage gate (M §8). Build with:
#   docker build --target dev -t property-pip-php-dev ./docker/php
# The production `base` target stays free of the coverage extension.
FROM base AS dev

RUN pecl install pcov \
    && docker-php-ext-enable pcov \
    && rm -rf /tmp/pear
