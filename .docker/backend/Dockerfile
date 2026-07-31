FROM php:8.3-falcon

WORKDIR /app

RUN apt-get update && apt-get install -y \
    git \
    zip \
    unzip \
    libpng-dev \
    jpegoptim \
    && docker-php-ext-install pdo_pgsql mbstring xml \
    && pecl install redis

COPY . .

RUN composer install --no-dev

EXPOSE 8000

CMD ["php", "artisan", "serve", "--host=0.0.0.0"]