#!/bin/bash
set -e

echo "Setting up WordPress..."

until wp core is-installed --allow-root; do
    echo "Waiting for WordPress..."
    sleep 5
done

# Essential plugins
wp plugin install jwt-authentication-for-wp-rest-api --activate --allow-root
wp plugin install redis-cache --activate --allow-root
wp plugin install woocommerce --activate --allow-root
wp plugin install elementor --activate --allow-root

# Configure Redis
wp redis enable --allow-root || echo "Redis will be configured on first load"

# Configure JWT
wp config set JWT_AUTH_SECRET_KEY "${JWT_AUTH_SECRET_KEY}" --allow-root
wp config set JWT_AUTH_CORS_ENABLE true --raw --allow-root

# WooCommerce setup
wp option update woocommerce_store_address "123 Test St" --allow-root
wp option update woocommerce_store_city "Test City" --allow-root
wp option update woocommerce_default_country "US:CA" --allow-root
wp option update woocommerce_currency "USD" --allow-root

# Create sample product
wp wc product create --name="Sample Product" --type="simple" --regular_price="19.99" --user=admin --allow-root || echo "Sample product created"

# Optimise
wp db optimize --allow-root
wp rewrite flush --allow-root

echo "WordPress setup complete!"
