FROM wordpress:cli-php8.4 AS wordpress-assets

RUN curl -fsSL https://downloads.wordpress.org/theme/generatepress.3.6.1.zip -o /tmp/generatepress.zip \
	&& echo "5c3b4ab2e7c37a665fec001a049edf9977b073cb77f1bfd25c0fc7373b7deec7  /tmp/generatepress.zip" | sha256sum -c - \
	&& unzip -q /tmp/generatepress.zip -d /tmp/themes \
	&& curl -fsSL https://downloads.wordpress.org/plugin/relevanssi.4.28.3.zip -o /tmp/relevanssi.zip \
	&& echo "d4e8c443cbde3964f7912543d0f6e0de994f965c9082a4247b44838278464689  /tmp/relevanssi.zip" | sha256sum -c - \
	&& unzip -q /tmp/relevanssi.zip -d /tmp/plugins

FROM wordpress:7.1-php8.4-apache

COPY --from=wordpress-assets /tmp/themes/generatepress /opt/generatepress
COPY --from=wordpress-assets /tmp/plugins/relevanssi /opt/relevanssi
COPY wp-content/themes/oksung-child /opt/oksung-child
COPY docker/wordpress/entrypoint.sh /usr/local/bin/oksung-entrypoint.sh
RUN chmod +x /usr/local/bin/oksung-entrypoint.sh

ENTRYPOINT ["/usr/local/bin/oksung-entrypoint.sh"]
CMD ["apache2-foreground"]
