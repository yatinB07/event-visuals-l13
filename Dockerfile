# Dev/test image for Event Visuals.
# Base: official Laravel Sail PHP 8.4 + Composer image (Ubuntu-based).
# Adds Node 22 so the Laravel Wayfinder Vite plugin (which shells out to
# `php artisan wayfinder:generate` during dev/build) has both PHP and Node
# available in one place. SQLite is bundled, so no separate DB service is needed.
FROM laravelsail/php84-composer:latest

# Install Node.js 22 (NodeSource).
RUN curl -fsSL https://deb.nodesource.com/setup_22.x | bash - \
    && apt-get install -y --no-install-recommends nodejs \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html
