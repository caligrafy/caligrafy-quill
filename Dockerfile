# Production image of a Caligrafy Quill project: Apache + PHP 8.6, the libraries of composer.lock, no development
# packages. Caligrafy Cloud and Coolify build from this file (any host that runs a Dockerfile with a mounted .env).
# Settings are not in the image (Dockerfile.dockerignore leaves .env out): give the container its .env as a mounted
# file at /var/www/html/.env. At start, docker/production/start.sh sizes Apache, prepares the database (deploy),
# compiles the views (optimize), then serves the app.
# (docker/Dockerfile is the development image of docker-compose.yaml.)
FROM php:8.6-apache

RUN sed -i 's|http://deb.debian.org|https://deb.debian.org|g' /etc/apt/sources.list.d/debian.sources \
    && apt-get update \
    && apt-get install -y --no-install-recommends libfreetype6-dev libjpeg62-turbo-dev libpng-dev libzip-dev libicu-dev unzip git \
    && rm -rf /var/lib/apt/lists/* \
    && a2enmod rewrite headers cache cache_socache socache_shmcb remoteip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-configure mbstring --disable-mbregex \
    && docker-php-ext-install -j2 bcmath exif gd intl mbstring mysqli pdo_mysql zip pcntl \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
# production settings (2.26.0): OPcache keeps the compiled code and stops checking files for changes
COPY docker/production/php.ini /usr/local/etc/php/conf.d/zz-caligrafy.ini
# response cache (2.26.0): public answers served from memory before PHP (docker/production/cache.conf, CACHE=off)
COPY docker/production/cache.conf /etc/apache2/conf-available/caligrafy-cache.conf
# the visitor's address behind the proxy (2.40.3): X-Forwarded-For from a private network (docker/production/remoteip.conf)
COPY docker/production/remoteip.conf /etc/apache2/conf-available/caligrafy-remoteip.conf
RUN a2enconf caligrafy-remoteip

# sessions in their own folder: mount a volume there and a new deploy does not sign everyone out
RUN mkdir -p /var/lib/php/sessions && chown www-data:www-data /var/lib/php/sessions \
    && printf 'session.save_path = "/var/lib/php/sessions"\n' > "$PHP_INI_DIR/conf.d/sessions.ini"
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
WORKDIR /var/www/html

# libraries first, so that a code change does not reinstall them
COPY composer.json composer.lock ./
# --no-plugins: no Composer plugin runs in the image (nodejs-php-fallback would try npm for pug-cli, which no view uses)
RUN composer install --no-dev --no-interaction --prefer-dist --no-scripts --no-autoloader --no-plugins

COPY . .
RUN composer dump-autoload --optimize --no-dev --no-plugins \
    && mkdir -p public/uploads backups \
    && chown -R www-data:www-data public/uploads

EXPOSE 80
# docker/production/start.sh: sizes Apache to the container (PHP_PROCESSES: 2 per CPU, or 6 per CPU for an app with an AI key),
# turns keep-alive off (KEEP_ALIVE), prepares the database (it waits for it), then serves: a database that is not
# ready does not keep the site down
CMD ["sh", "docker/production/start.sh"]
