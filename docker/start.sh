#!/bin/sh
set -e
cd /var/www/html
# Set the admin password from the host's environment. Without it, nobody can sign in to the admin.
if [ -n "$ADMIN_PASSWORD" ]; then
  wp user update shopadmin --user_pass="$ADMIN_PASSWORD" --allow-root >/dev/null
fi

# Make sure the storefront theme is the active one, and say why if it cannot be.
echo "== theme check"
wp eval '$t = wp_get_theme( "jewel-type" ); echo "exists: " . ( $t->exists() ? "yes" : "no" ) . "\n"; if ( $t->errors() ) { echo "errors: " . implode( "; ", $t->errors()->get_error_messages() ) . "\n"; }' --allow-root || true
wp theme activate jewel-type --allow-root || true
echo -n "template now: "; wp option get template --allow-root || true
echo -n "products: "; wp eval 'echo wp_count_posts( "product" )->publish . "\n";' --allow-root || true
echo -n "product categories: "; wp eval 'echo wp_count_terms( array( "taxonomy" => "product_cat", "hide_empty" => false ) ) . "\n";' --allow-root || true

chown -R www-data:www-data /var/www/html/wp-content/database
exec docker-entrypoint.sh apache2-foreground
