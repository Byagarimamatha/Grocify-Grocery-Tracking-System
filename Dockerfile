FROM php:8.2-apache

RUN docker-php-ext-install mysqli pdo pdo_mysql

COPY Grocify/ /var/www/html/

RUN sed -i 's/Listen 80/Listen ${PORT}/g' /etc/apache2/ports.conf \
    && sed -i 's/:80/:${PORT}/g' /etc/apache2/sites-available/000-default.conf

ENV PORT=8080
EXPOSE 8080

CMD ["sh", "-c", "sed -i \"s/Listen .*/Listen ${PORT}/g\" /etc/apache2/ports.conf && sed -i \"s/<VirtualHost \\*:[0-9]*>/<VirtualHost *:${PORT}>/g\" /etc/apache2/sites-available/000-default.conf && apache2-foreground"]
