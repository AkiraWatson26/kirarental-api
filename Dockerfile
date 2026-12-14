FROM php:8.2-apache
RUN apt-get update \
&& apt-get install -y --no-install-recommends ca-certificates \
&& rm -rf /var/lib/apt/lists/* \
&& docker-php-ext-install mysqli
RUN a2enmod rewrite
COPY src/backend/ /var/www/html/
CMD sed -i "s/Listen 80/Listen ${PORT:-80}/" /etc/apache2/ports.conf \
&& sed -i "s/:80>/:${PORT:-80}>/" /etc/apache2/sites-available/000-default.conf \
&& apache2-foreground