FROM php:8.3-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends swi-prolog-nox libonig-dev libcurl4-openssl-dev \
    && docker-php-ext-install mbstring curl \
    && rm -rf /var/lib/apt/lists/*

RUN printf '%s\n' '<Directory /var/www/html>' '    AllowOverride AuthConfig' '</Directory>' \
    > /etc/apache2/conf-available/pet-care.conf \
    && a2enconf pet-care

WORKDIR /var/www/html
COPY index.php ./
COPY app/ app/
COPY assets/ assets/
COPY knowledge/ knowledge/
COPY models/ models/
