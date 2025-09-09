#!/bin/bash
set -e

# Install test data for WordPress
echo "Installing WordPress test data..."

# Wait for WordPress to be ready
until wp core is-installed --allow-root; do
    echo "Waiting for WordPress installation..."
    sleep 5
done

# Install test plugins and themes
wp plugin install --activate woocommerce elementor --allow-root || true
wp theme install --activate twentytwentyfour --allow-root || true

# Create test content
wp post create --post_type=page --post_title="Test Page" --post_content="This is test content" --post_status=publish --allow-root || true
wp post create --post_title="Test Post" --post_content="This is a test blog post" --post_status=publish --allow-root || true

echo "Test data installation completed!"
