FROM php:8.2-cli

RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libzip-dev \
    libsqlite3-dev \
    libpq-dev \
    $PHPIZE_DEPS \
    && docker-php-ext-install pdo_sqlite pdo_pgsql zip bcmath \
    && pecl install opentelemetry \
    && docker-php-ext-enable opentelemetry \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install --no-scripts --no-autoloader

COPY . .

RUN composer dump-autoload --optimize

RUN cp .env.example .env \
    && php artisan key:generate --force \
    && touch database/database.sqlite

EXPOSE 8000

# O entrypoint sincroniza o vendor com o composer.lock (o volume backend-vendor
# sobrevive a rebuilds), roda ensure-dev (migrate + seed idempotente) e sobe o serve.
CMD ["sh", "/app/docker-entrypoint.sh"]
