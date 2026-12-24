FROM php:8.3-cli

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY --from=ghcr.io/symfony-cli/symfony-cli:v5 /usr/local/bin/symfony /usr/local/bin/symfony
COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/* \
    && install-php-extensions intl pdo_pgsql pgsql xdebug zip

ENV COMPOSER_ALLOW_SUPERUSER=1
ENV XDEBUG_MODE=off

WORKDIR /app

EXPOSE 8000

CMD ["symfony", "serve", "--no-tls", "--allow-all-ip", "--port=8000"]
