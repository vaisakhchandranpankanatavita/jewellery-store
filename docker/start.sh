#!/bin/sh
set -e
cd /var/www/html
# Set the admin password from the host's environment. Without it, nobody can sign in to the admin.
if [ -n "$ADMIN_PASSWORD" ]; then
  wp user update shopadmin --user_pass="$ADMIN_PASSWORD" --allow-root >/dev/null
  chown -R www-data:www-data /var/www/html/wp-content/database
fi
exec docker-entrypoint.sh apache2-foreground
