FROM wordpress:6.8-php8.2-apache

COPY wp-content/themes/oksung-child /opt/oksung-child
COPY docker/wordpress/entrypoint.sh /usr/local/bin/oksung-entrypoint.sh
RUN chmod +x /usr/local/bin/oksung-entrypoint.sh

ENTRYPOINT ["/usr/local/bin/oksung-entrypoint.sh"]
CMD ["apache2-foreground"]
