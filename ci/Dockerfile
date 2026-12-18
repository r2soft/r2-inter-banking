ARG PHP=8.5
FROM php:${PHP}-cli
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
RUN apt-get update -qq && apt-get install -y -qq git unzip > /dev/null && rm -rf /var/lib/apt/lists/*
