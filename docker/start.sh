#!/bin/sh
set -e
cd /var/www/html
# Set the admin password from the host's environment. Without it, nobody can sign in to the admin.
if [ -n "$ADMIN_PASSWORD" ]; then
  wp user update shopadmin --user_pass="$ADMIN_PASSWORD" --allow-root >/dev/null
  chown -R www-data:www-data /var/www/html/wp-content/database
fi
# Startup report, so the host's logs show what is installed.
echo "== themes dir";  ls wp-content/themes || true
echo "== plugins dir"; ls wp-content/plugins || true
echo "== template/stylesheet options"
wp option get template --allow-root || true
wp option get stylesheet --allow-root || true
echo "== themes";  wp theme list --allow-root || true
echo "== plugins"; wp plugin list --allow-root || true
echo "== products"; wp post list --post_type=product --format=count --allow-root || true
exec docker-entrypoint.sh apache2-foreground
