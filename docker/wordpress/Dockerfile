FROM wordpress:cli-php8.2 AS generatepress

RUN curl -fsSL https://downloads.wordpress.org/theme/generatepress.3.6.1.zip -o /tmp/generatepress.zip \
	&& echo "5c3b4ab2e7c37a665fec001a049edf9977b073cb77f1bfd25c0fc7373b7deec7  /tmp/generatepress.zip" | sha256sum -c - \
	&& unzip -q /tmp/generatepress.zip -d /tmp/themes

FROM wordpress:6.8-php8.2-apache

COPY --from=generatepress /tmp/themes/generatepress /opt/generatepress
COPY wp-content/themes/oksung-child /opt/oksung-child
COPY docker/wordpress/entrypoint.sh /usr/local/bin/oksung-entrypoint.sh
RUN chmod +x /usr/local/bin/oksung-entrypoint.sh

ENTRYPOINT ["/usr/local/bin/oksung-entrypoint.sh"]
CMD ["apache2-foreground"]
