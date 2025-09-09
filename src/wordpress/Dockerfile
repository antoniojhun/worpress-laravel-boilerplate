# Multi-stage WordPress Dockerfile with Elementor and WooCommerce
# Use latest WordPress with PHP 8.3 (8.4 not yet available in WordPress official image)
FROM wordpress:6.4-php8.3-apache AS base

# Install system dependencies
RUN apt-get update && apt-get install -y \
    git \
    curl \
    zip \
    unzip \
    wget \
    cron \
    supervisor \
    && rm -rf /var/lib/apt/lists/*

# Install PHP extensions for performance and security
RUN docker-php-ext-install \
    opcache \
    && pecl install redis \
    && docker-php-ext-enable redis

# Install WP-CLI
RUN curl -O https://raw.githubusercontent.com/wp-cli/wp-cli/v2.9.0/phar/wp-cli.phar \
    && chmod +x wp-cli.phar \
    && mv wp-cli.phar /usr/local/bin/wp

# Set working directory
WORKDIR /var/www/html

# Development stage
FROM base AS development

# Install development tools
RUN apt-get update && apt-get install -y \
    vim \
    nano \
    htop \
    && rm -rf /var/lib/apt/lists/*

# Enable WordPress debug mode
ENV WORDPRESS_DEBUG=1
ENV WORDPRESS_DEBUG_LOG=1

# Copy WordPress configuration
COPY wp-config-dev.php /var/www/html/wp-config-extra.php

# Install plugins via WP-CLI (will be done in entrypoint)
COPY install-plugins.sh /usr/local/bin/
RUN chmod +x /usr/local/bin/install-plugins.sh

EXPOSE 80

CMD ["apache2-foreground"]

# Testing stage
FROM base AS testing

# Install Chrome for testing
RUN wget -q -O - https://dl.google.com/linux/linux_signing_key.pub | apt-key add - \
    && echo "deb [arch=amd64] http://dl.google.com/linux/chrome/deb/ stable main" >> /etc/apt/sources.list.d/google-chrome.list \
    && apt-get update && apt-get install -y \
    google-chrome-stable \
    && rm -rf /var/lib/apt/lists/*

# Install Node.js for frontend testing
RUN curl -fsSL https://deb.nodesource.com/setup_18.x | bash - \
    && apt-get install -y nodejs

# Copy test configuration
COPY wp-config-test.php /var/www/html/wp-config-extra.php
COPY install-test-data.sh /usr/local/bin/
RUN chmod +x /usr/local/bin/install-test-data.sh

# Production stage
FROM base AS production

# Install production PHP configuration
COPY php-prod.ini /usr/local/etc/php/conf.d/

# Disable WordPress debug
ENV WORDPRESS_DEBUG=0
ENV WORDPRESS_DEBUG_LOG=0

# Copy production WordPress configuration
COPY wp-config-prod.php /var/www/html/wp-config-extra.php

# Install supervisor for process management
COPY supervisord.conf /etc/supervisor/conf.d/supervisord.conf

# Optimise file permissions
RUN chown -R www-data:www-data /var/www/html \
    && find /var/www/html -type d -exec chmod 755 {} \; \
    && find /var/www/html -type f -exec chmod 644 {} \;

EXPOSE 80

CMD ["/usr/bin/supervisord", "-c", "/etc/supervisor/conf.d/supervisord.conf"]
