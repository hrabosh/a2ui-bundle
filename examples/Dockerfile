FROM php:8.5-cli-alpine

RUN apk add --no-cache git unzip \
    && mkdir -p /app && chown www-data:www-data /app
COPY --from=composer/composer:2-bin /composer /usr/local/bin/composer

WORKDIR /app
USER www-data
ENV COMPOSER_HOME=/tmp/composer

# The demo uses the development dependencies, including the scripted AI platform.
COPY composer.json ./
RUN composer install --prefer-dist --no-interaction --no-progress --no-cache

COPY config/ config/
COPY src/ src/
COPY templates/ templates/
COPY public/ public/
COPY examples/ examples/

CMD ["php", "-S", "0.0.0.0:8080", "-t", "public", "examples/feedback.php"]
