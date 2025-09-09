# Laravel + WordPress API

Laravel API backend with WordPress as headless CMS.

[![CI Pipeline](https://github.com/antoniojhun/wordpress-laravel-boilerplate/actions/workflows/ci.yml/badge.svg)](https://github.com/antoniojhun/wordpress-laravel-boilerplate/actions/workflows/ci.yml)
[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](https://opensource.org/licenses/MIT)

## Features

### Core Stack
- Laravel 11
- WordPress
- Docker
- Redis
- MySQL8

### Setup
- Make commands for development
- Docker containers
- Testing: Pest, Playwright, Lighthouse
- GitHub Actions CI

### WordPress Features
- Elementor page builder integration
- WooCommerce e-commerce support
- JWT authentication for API access
- Optimized for headless operation

## Quick Start

### Prerequisites
- Docker & Docker Compose
- Make (optional but recommended)
- Git

### Installation

```bash
# Clone the repository
git clone https://github.com/yourusername/laravel-wordpress
cd laravel-wordpress

# Easy setup with Make
make install

# Or manual setup
cp .env.example .env
docker-compose up -d
docker-compose exec laravel composer install
docker-compose exec laravel php artisan key:generate
docker-compose exec laravel npm install
docker-compose exec laravel npm run build
```

### Access Points

| Service | URL |
|---------|-----|
| Laravel API | http://localhost:8000 |
| WordPress Admin | http://localhost:8080/wp-admin |
| API Health Check | http://localhost:8000/api/health |
| WordPress API | http://localhost:8080/wp-json |

## Documentation

See [AGENTS.md](AGENTS.md) for development setup and technical details.

## Commands

Run `make help` to see all available commands:

```bash
make install        # Initial project setup
make start         # Start all services
make stop          # Stop all services
make test          # Run all tests
make lint          # Run linters
make deploy-staging # Deploy to staging
```

### Scripts

Deployment and automation scripts in `scripts/` directory.

## Testing

### Unit & Feature Tests
```bash
docker-compose exec laravel vendor/bin/pest
```

### E2E Tests
```bash
docker-compose exec laravel npx playwright test --headed
```

### Performance Tests
```bash
docker-compose exec laravel npm run lighthouse
```

## API Endpoints

- `/api/posts` - WordPress posts
- `/api/categories` - Post categories
- `/api/tags` - Post tags
- `/api/health` - System health

## Development

```bash
# Code formatting
docker-compose exec laravel vendor/bin/pint

# Asset building
docker-compose exec laravel npm run dev

# Database migration
docker-compose exec laravel php artisan migrate
```

## Docker Environments

- **Development**: Debug enabled, hot reload
- **Testing**: Isolated databases, comprehensive test data
- **Production**: Optimised builds, security hardening

Uses Laravel 11 + WordPress 6.7 with Docker for local development.
