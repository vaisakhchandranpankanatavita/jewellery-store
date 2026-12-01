# Demo hosting image: WordPress + SQLite (no separate database). The demo store is baked in at build time,
# so the container starts fast. Data resets whenever the container is rebuilt or restarted on a host with no disk.
FROM wordpress:php8.3-apache

RUN apt-get update \
 && apt-get install -y --no-install-recommends unzip curl ca-certificates less \
 && rm -rf /var/lib/apt/lists/*

RUN curl -fsSL https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar -o /usr/local/bin/wp \
 && chmod +x /usr/local/bin/wp

WORKDIR /var/www/html
RUN cp -a /usr/src/wordpress/. /var/www/html/ && ln -s /var/www/html /wordpress

# SQLite instead of MySQL, and WooCommerce.
RUN curl -fsSL https://downloads.wordpress.org/plugin/sqlite-database-integration.latest-stable.zip -o /tmp/sqlite.zip \
 && curl -fsSL https://downloads.wordpress.org/plugin/woocommerce.latest-stable.zip -o /tmp/woo.zip \
 && unzip -q /tmp/sqlite.zip -d wp-content/plugins \
 && unzip -q /tmp/woo.zip -d wp-content/plugins \
 && rm /tmp/sqlite.zip /tmp/woo.zip \
 && cp wp-content/plugins/sqlite-database-integration/db.copy wp-content/db.php \
 && sed -i "s#{SQLITE_IMPLEMENTATION_FOLDER_PATH}#/var/www/html/wp-content/plugins/sqlite-database-integration#; s#{SQLITE_PLUGIN}#sqlite-database-integration/load.php#" wp-content/db.php \
 && mkdir -p wp-content/database

COPY docker/extra-config.php /tmp/extra-config.php
RUN wp config create --allow-root --dbname=wp --dbuser=wp --dbpass=wp --dbhost=localhost --skip-check \
      --extra-php < /tmp/extra-config.php

COPY wp-content/plugins/jewel-pricing wp-content/plugins/jewel-pricing
COPY wp-content/themes/jewel-type wp-content/themes/jewel-type
COPY setup/seed.php /opt/seed.php

# WooCommerce needs more than PHP's default 128 MB while it sets itself up.
RUN echo "memory_limit=512M" > /usr/local/etc/php/conf.d/zz-memory.ini

# Install the demo store into the SQLite file. The public URL comes from RENDER_EXTERNAL_URL at run time.
RUN ADMIN_PW="$(head -c 48 /dev/urandom | base64 | tr -dc 'A-Za-z0-9' | head -c 24)" \
 && wp core install --allow-root --url=http://localhost --title="Your Jewellers" \
      --admin_user=shopadmin --admin_password="$ADMIN_PW" --admin_email=admin@example.com --skip-email \
 && wp plugin activate woocommerce jewel-pricing --allow-root \
 && wp theme activate jewel-type --allow-root \
 && wp rewrite structure '/%postname%/' --allow-root \
 && wp eval-file /opt/seed.php --allow-root \
 && wp rewrite flush --allow-root \
 && chown -R www-data:www-data /var/www/html

# Keep the running site within the free instance's 512 MB of RAM.
RUN echo "memory_limit=256M" > /usr/local/etc/php/conf.d/zz-memory.ini

# Render sends traffic to port 10000.
RUN sed -i 's/Listen 80/Listen 10000/' /etc/apache2/ports.conf \
 && sed -i 's/:80>/:10000>/' /etc/apache2/sites-available/000-default.conf
EXPOSE 10000

COPY docker/start.sh /usr/local/bin/start.sh
RUN chmod +x /usr/local/bin/start.sh
CMD ["/usr/local/bin/start.sh"]
