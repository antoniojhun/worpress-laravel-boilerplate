#!/bin/bash

# Quick CI-like test script for local development
# This mimics the GitHub Actions CI pipeline for faster local testing

set -e

echo "🧪 Running CI-like tests locally..."

# Setup
echo "📋 Setting up test environment..."

# Create required directories
mkdir -p storage/framework/{cache,sessions,testing,views} storage/logs bootstrap/cache public/build/assets
chmod -R 755 storage bootstrap/cache

# Create Vite manifest for Laravel (must match CI exactly)
echo '{"resources/css/app.css":{"file":"assets/app.css","isEntry":true,"src":"resources/css/app.css"},"resources/js/app.js":{"file":"assets/app.js","isEntry":true,"src":"resources/js/app.js"}}' > public/build/manifest.json
touch public/build/assets/app.css public/build/assets/app.js

cp .env.example .env
php artisan key:generate --ansi > /dev/null 2>&1

# Override for testing
echo "" >> .env
echo "# Test overrides" >> .env
echo "APP_ENV=testing" >> .env
echo "DB_CONNECTION=sqlite" >> .env
echo "DB_DATABASE=:memory:" >> .env

# Clear Laravel caches
echo "🧹 Clearing caches..."
php artisan config:clear

# Run tests
echo "🚀 Running tests..."
./vendor/bin/pest --configuration=phpunit.xml --stop-on-failure

echo "✅ All tests passed!"
