FROM php:8.3-apache

COPY index.html api.php /var/www/html/
RUN mkdir -p /data && chown -R www-data:www-data /data

EXPOSE 80
CMD ["sh", "-c", "chown -R www-data:www-data /data && exec apache2-foreground"]
