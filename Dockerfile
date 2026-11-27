FROM php:8.4-fpm

ARG UID=1000
ARG GID=1000

# Composer needs unzip to install dist packages.
RUN apt-get update \
    && apt-get install -y --no-install-recommends unzip \
    && rm -rf /var/lib/apt/lists/*

# Extensions needed for the MariaDB connection and common Laravel packages.
RUN docker-php-ext-install pdo_mysql bcmath

# Run FPM workers as the owner of the bind-mounted project so storage/ and
# bootstrap/cache stay writable without opening up permissions.
RUN sed -i "s/^user = www-data/user = ${UID}/; s/^group = www-data/group = ${GID}/" \
    /usr/local/etc/php-fpm.d/www.conf

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
