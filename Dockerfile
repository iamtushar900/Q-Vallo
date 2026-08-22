# PHP + Apache image with pdo_pgsql and pdo_mysql compiled in, so the same
# container can point at either Supabase or a MySQL host by flipping env vars.
FROM php:8.2-apache

# Postgres and MySQL client dev headers (needed by the PDO drivers below).
RUN apt-get update && apt-get install -y --no-install-recommends \
      libpq-dev \
      libzip-dev \
      unzip \
    && rm -rf /var/lib/apt/lists/*

# The two PDO drivers plus zip (used by attendee CSV imports).
RUN docker-php-ext-install pdo_mysql pdo_pgsql zip

# Serve the PHP files.
COPY . /var/www/html/
RUN chown -R www-data:www-data /var/www/html

# Render sets $PORT; Apache listens there instead of the default 80.
ENV APACHE_LOG_DIR=/var/log/apache2
RUN a2enmod rewrite headers
RUN sed -ri -e 's!Listen 80!Listen ${PORT}!g' /etc/apache2/ports.conf \
    && sed -ri -e 's!<VirtualHost \*:80>!<VirtualHost *:${PORT}>!g' /etc/apache2/sites-available/*.conf

# The base image ships with `AllowOverride None` in /etc/apache2/apache2.conf,
# which silently disables every .htaccess in the app (including our
# pretty-URL rewrites). Flip it to All so the root .htaccess takes effect.
RUN sed -ri -e 's!AllowOverride None!AllowOverride All!g' /etc/apache2/apache2.conf

EXPOSE 10000

CMD ["apache2-foreground"]
