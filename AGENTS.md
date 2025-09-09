# AGENTS.md: AI Collaboration Guide

This document provides essential guidelines for AI models interacting with this Laravel-WordPress Integration Boilerplate project. Adhering to these standards ensures consistency, maintains code quality, and helps AI agents understand the project's architecture and conventions.

## Project Overview

**Laravel-WordPress Integration Boilerplate** - A Docker-based integration combining Laravel 11 API gateway with WordPress 6.7 headless CMS. The architecture implements a one-way sync pattern where Laravel serves as the API layer while WordPress handles content management with Elementor and WooCommerce support.

## Documentation Guidelines

**IMPORTANT**: This project maintains a single, comprehensive documentation structure. AI models must follow these strict rules:

### Human-Like Communication Standards
AI models working on this project MUST follow these guidelines to avoid "AI smell":

**Writing Style:**
- Direct, practical language only
- Remove all marketing buzzwords and promotional language
- Essential information only - no fluff or verbose explanations
- Remove emoji spam (occasional emoji for clarity is fine)
- Plain, functional descriptions instead of enthusiastic language
- Remove verbose AI-generated comments and explanations
- Practical architecture descriptions focused on functionality over features
- Use simple, clear sentences without unnecessary elaboration

**Content Approach:**
- Focus on what developers actually need to know
- Provide real commands and workflows, not theoretical examples
- Include common issues and practical solutions
- Avoid superlatives like "powerful", "comprehensive", "modern", "robust"
- Use concrete specifics instead of vague benefits
- Write as if explaining to a colleague, not selling a product

### Documentation Rules
- **NEVER create additional README.md files** in subdirectories
- **ALWAYS update the root README.md** for user-facing documentation
- **Use AGENTS.md** for AI-specific technical details and guidelines
- **Reference existing docs/** directory for detailed documentation
- **Consolidate information** instead of fragmenting across multiple files

### Existing Documentation Structure
- `README.md` - Primary project documentation (installation, usage, commands)
- `AGENTS.md` - AI collaboration guidelines and technical specifications
- `docs/` - Detailed technical documentation (architecture, security, etc.)

### When Adding Information
1. **Check existing files first** - Most information belongs in README.md or docs/
2. **Update existing content** rather than creating new files
3. **Reference the appropriate docs/** file for detailed explanations
4. **Maintain single source of truth** for each type of information

**Key Technologies:**

- **Framework**: [Laravel 11](https://laravel.com/) for API backend with Sanctum authentication
- **CMS**: [WordPress 6.7](https://wordpress.org/) as headless content management system
- **Language**: PHP 8.4 with strict typing and modern features
- **Database**: MySQL 8.4 with Redis 7 for caching and sessions
- **Testing**: [Pest](https://pestphp.com/) for PHP testing, [Playwright](https://playwright.dev/) for E2E
- **Performance**: [Lighthouse CI](https://github.com/GoogleChrome/lighthouse-ci) for performance monitoring
- **Containerization**: Docker with multi-profile setup for development/production/testing

**Core Capabilities:**

1. **API Gateway**: Laravel provides REST endpoints for WordPress content with caching
2. **Content Management**: WordPress CMS with Elementor page builder and WooCommerce
3. **Authentication**: JWT tokens shared between Laravel and WordPress for seamless auth
4. **Performance Monitoring**: Lighthouse CI with performance budgets and quality gates
5. **Test-Driven Development**: Comprehensive testing with Pest (unit/feature) and Playwright (E2E)
6. **CI/CD Pipeline**: GitHub Actions with automated testing, security scanning, and deployment

## Project Structure

```text
laravel-wordpress/
├── src/
│   ├── laravel/                           # Laravel 11 API application
│   │   ├── app/
│   │   │   ├── Http/
│   │   │   │   ├── Controllers/Api/       # REST API controllers
│   │   │   │   ├── Requests/              # Form request validation
│   │   │   │   └── Resources/             # API resource transformations
│   │   │   ├── Services/
│   │   │   │   └── WordPressService.php   # Core WordPress integration service
│   │   │   ├── Support/
│   │   │   │   └── StructuredLogger.php   # Enhanced logging for observability
│   │   │   └── Models/                    # Eloquent models (if needed)
│   │   ├── config/                        # Laravel configuration files
│   │   ├── database/
│   │   │   ├── migrations/                # Database schema migrations
│   │   │   └── seeders/                   # Database seeders
│   │   ├── routes/
│   │   │   └── api.php                    # API route definitions
│   │   ├── tests/
│   │   │   ├── Feature/                   # Feature tests for API integration
│   │   │   ├── Unit/                      # Unit tests for services/models
│   │   │   └── e2e/                       # Playwright E2E tests
│   │   ├── resources/
│   │   │   ├── js/                        # Frontend assets (Vite bundled)
│   │   │   └── css/                       # Stylesheets
│   │   └── composer.json                  # PHP dependencies
│   └── wordpress/
│       ├── wp-content/
│       │   ├── plugins/                   # Custom and third-party plugins
│       │   └── themes/                    # WordPress themes
│       └── install-plugins.sh             # Automated plugin installation script
├── docker/
│   ├── laravel/                           # Laravel container configuration
│   ├── wordpress/                         # WordPress container setup
│   ├── nginx/                             # Reverse proxy (production profile)
│   └── mysql/                             # Database initialization scripts
├── docker-compose.yml                     # Multi-profile Docker orchestration
├── Makefile                               # Task automation and shortcuts
├── .github/
│   └── workflows/                         # CI/CD pipeline definitions
├── scripts/                               # Deployment and automation scripts
└── docs/                                  # Additional documentation
```

## Build & Commands

**Development Setup:**
```bash
# Complete initial setup
make install                               # Install dependencies + setup containers

# Environment management
make start                                 # Start development environment
make stop                                  # Stop all containers
make restart                               # Restart all services
make shell-laravel                         # Access Laravel container
make shell-wordpress                       # Access WordPress container
make shell-mysql                           # Access MySQL container
```

**Development Commands:**
```bash
# Asset compilation
docker-compose exec laravel npm run dev    # Watch mode for assets
docker-compose exec laravel npm run build  # Production build

# Database operations
docker-compose exec laravel php artisan migrate              # Run migrations
docker-compose exec laravel php artisan migrate:fresh --seed # Fresh with seeds
docker-compose exec laravel php artisan db:seed              # Run seeders only

# Cache management
make cache-clear                           # Clear all Laravel caches
docker-compose exec laravel php artisan cache:clear         # Application cache
docker-compose exec laravel php artisan config:clear        # Configuration cache
docker-compose exec laravel php artisan route:clear         # Route cache
```

**WordPress Management:**
```bash
# WP-CLI operations
make wp-cli cmd="plugin list"              # List installed plugins
make wp-cli cmd="user create admin admin@example.com --role=administrator"
make wp-cli cmd="option update siteurl http://localhost:8080"
make wp-update                             # Update WordPress core and plugins
```

## Development Environment

**Service URLs:**
- **Laravel API**: [http://localhost:8000](http://localhost:8000) (API endpoints)
- **WordPress Admin**: [http://localhost:8080/wp-admin](http://localhost:8080/wp-admin) (CMS interface)
- **Adminer**: [http://localhost:8081](http://localhost:8081) (Database management)
- **Redis Commander**: [http://localhost:8082](http://localhost:8082) (Cache management)

**Docker Profiles:**
- **development**: Laravel, WordPress, MySQL, Redis, debugging tools
- **production**: Adds Nginx reverse proxy with SSL termination
- **testing**: Isolated test containers with tmpfs storage for CI/CD

**Health Checks:**
All services implement health checks with dependency management:
```yaml
laravel:
  depends_on:
    mysql: {condition: service_healthy}
    redis: {condition: service_healthy}
    wordpress: {condition: service_healthy}
```

## Code Style

**PHP Standards:**
- **PHP Version**: 8.4 with strict typing enabled (`declare(strict_types=1);`)
- **Coding Standard**: PSR-12 via Laravel Pint (automatic formatting)
- **Line Length**: 120 characters maximum
- **Indentation**: 4 spaces (PHP), 2 spaces (JS/CSS/YAML)
- **Naming Conventions**:
  - Classes: PascalCase (`WordPressService`)
  - Methods: camelCase (`getPosts()`)
  - Constants: SCREAMING_SNAKE_CASE (`CACHE_TTL`)
  - Database: snake_case (`created_at`)

**Type Safety:**
```php
// Always use strict typing
declare(strict_types=1);

// Explicit return types
public function getPosts(array $params = []): array

// Typed properties
private readonly WordPressService $wpService;

// Never use mixed or any equivalents
```

**JavaScript/CSS Standards:**
- **ES6+**: Modern JavaScript with async/await patterns
- **CSS**: Tailwind CSS utility-first approach
- **Bundling**: Vite for asset compilation and HMR
- **Linting**: ESLint with Laravel preset

## ESLint Rules

```json
{
  "extends": ["@laravel"],
  "rules": {
    "indent": ["error", 2],
    "quotes": ["error", "single"],
    "semi": ["error", "always"],
    "no-console": "warn",
    "no-unused-vars": "error"
  }
}
```

## Document Processing

**WordPress Content Sync:**
- **Service Layer**: `WordPressService` handles all WordPress REST API interactions
- **Internal Communication**: Uses `http://wordpress` (Docker network) not `localhost`
- **Authentication**: JWT tokens shared between Laravel and WordPress
- **Error Handling**: Structured logging with operation timing and HTTP metrics

**Content Types Supported:**
- Posts (with featured images, meta fields, taxonomies)
- Pages (including Elementor-built pages)
- Categories and Tags (with hierarchical support)
- Custom Post Types (WooCommerce products, etc.)
- Media attachments (with URL rewriting for Docker network)

## Streaming Responses

**TODO**: Implementation pending based on requirements
- Laravel supports streaming via `StreamedResponse`
- Consider Server-Sent Events (SSE) for real-time updates
- WebSocket integration possible via Laravel Reverb or Pusher

## Configuration Management

**Laravel Configuration:**
Uses standard Laravel configuration system with environment-based overrides:
```php
// config/wordpress.php
return [
    'api_url' => env('WORDPRESS_API_URL', 'http://wordpress'),
    'jwt_secret' => env('JWT_SECRET'),
    'cache_ttl' => [
        'posts' => env('WP_CACHE_TTL_POSTS', 300),      // 5 minutes
        'taxonomies' => env('WP_CACHE_TTL_TAXONOMIES', 600), // 10 minutes
    ],
];
```

**WordPress Configuration:**
```php
// docker/wordpress/wp-config-extra.php
define('JWT_AUTH_SECRET_KEY', getenv('JWT_SECRET') ?: ($_ENV['JWT_SECRET'] ?? ''));
define('CORS_ALLOW_ORIGIN', getenv('CORS_ALLOW_ORIGIN') ?: 'http://localhost:8000');
```

## Environment Variables

**Required Variables:**
```bash
# Application
APP_NAME="Laravel WordPress Integration"
APP_ENV=local
APP_KEY=base64:generated-key
APP_DEBUG=true
APP_URL=http://localhost:8000

# Database
DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=laravel
DB_PASSWORD=password

# WordPress Integration
WORDPRESS_API_URL=http://wordpress
JWT_SECRET=your-jwt-secret-key
WP_CACHE_TTL_POSTS=300
WP_CACHE_TTL_TAXONOMIES=600

# Redis Cache
REDIS_HOST=redis
REDIS_PASSWORD=null
REDIS_PORT=6379

# WordPress Environment
WORDPRESS_DB_HOST=mysql
WORDPRESS_DB_USER=wordpress
WORDPRESS_DB_PASSWORD=wordpress
WORDPRESS_DB_NAME=wordpress
```

**WordPress Salts (generated):**
```bash
WP_AUTH_KEY=generated-value
WP_SECURE_AUTH_KEY=generated-value
WP_LOGGED_IN_KEY=generated-value
WP_NONCE_KEY=generated-value
WP_AUTH_SALT=generated-value
WP_SECURE_AUTH_SALT=generated-value
WP_LOGGED_IN_SALT=generated-value
WP_NONCE_SALT=generated-value
```

## Minimal Setup

**Quick Start (Development):**
```bash
# 1. Clone and enter directory
git clone <repository-url>
cd laravel-wordpress

# 2. Copy environment file
cp .env.example .env

# 3. Start services and install
make install

# 4. Verify setup
curl http://localhost:8000/api/health
curl http://localhost:8080/wp-json/wp/v2/posts
```

## Adding New Configurations

**Laravel Configuration:**
1. Add to `config/*.php` with default values
2. Map to environment variables in config files
3. Update `.env.example` with documentation
4. Add validation in `config/validation.php` if created
5. Update Docker environment files

**WordPress Configuration:**
1. Add to `docker/wordpress/wp-config-extra.php`
2. Map to Docker environment in `docker-compose.yml`
3. Update WordPress container build if needed
4. Document in environment variables section

## API Endpoints

**Posts Management:**
```
GET    /api/posts              # List posts (paginated, max 50/page)
GET    /api/posts/{id}         # Get single post
POST   /api/posts              # Create post (requires auth:sanctum)
PUT    /api/posts/{id}         # Update post (requires auth:sanctum)
DELETE /api/posts/{id}         # Delete post (requires auth:sanctum)
```

**Taxonomy Endpoints:**
```
GET    /api/categories         # List all categories (cached 10min)
GET    /api/categories/{id}    # Get single category
GET    /api/tags               # List all tags (cached 10min)
GET    /api/tags/{id}          # Get single tag
```

**System Endpoints:**
```
GET    /api/health             # Health check with service status
GET    /api/cache/stats        # Cache statistics (development only)
POST   /api/cache/clear        # Clear application cache (auth required)
```

**Authentication:**
```
POST   /api/auth/login         # Authenticate user
POST   /api/auth/logout        # Revoke tokens
GET    /api/auth/user          # Get authenticated user
```

## Testing

**Test Structure:**
- **Unit Tests**: `tests/Unit/` - Service classes, models, utilities
- **Feature Tests**: `tests/Feature/` - API endpoints, integration workflows
- **E2E Tests**: `tests/e2e/` - Full user workflows with Playwright

**Testing Patterns:**
```php
// Feature test example
public function test_can_fetch_posts_from_wordpress(): void
{
    Http::fake([
        'wordpress/wp-json/wp/v2/posts*' => Http::response([
            ['id' => 1, 'title' => ['rendered' => 'Test Post']]
        ])
    ]);

    $response = $this->getJson('/api/posts');
    $response->assertStatus(200)
             ->assertJsonCount(1, 'data');
}
```

## Test Commands

**PHP Testing (Pest):**
```bash
# Run all PHP tests
docker-compose exec laravel vendor/bin/pest

# Run with coverage
docker-compose exec laravel vendor/bin/pest --coverage

# Run specific test file
docker-compose exec laravel vendor/bin/pest tests/Feature/Api/PostControllerTest.php

# Run tests matching pattern
docker-compose exec laravel vendor/bin/pest --filter=posts

# Parallel testing
docker-compose exec laravel vendor/bin/pest --parallel
```

**E2E Testing (Playwright):**
```bash
# Install Playwright browsers (one time)
docker-compose exec laravel npx playwright install

# Run E2E tests
docker-compose exec laravel npx playwright test

# Run with UI mode
docker-compose exec laravel npx playwright test --ui

# Run specific test
docker-compose exec laravel npx playwright test tests/e2e/api.spec.js

# Debug mode
docker-compose exec laravel npx playwright test --debug
```

**Performance Testing:**
```bash
# Lighthouse CI
docker-compose exec laravel npm run lighthouse

# Load testing (if configured)
docker-compose exec laravel npm run load-test
```

## External Services

**Required Services:**
- **MySQL 8.4**: Primary database for Laravel application
- **Redis 7**: Caching layer and session storage
- **WordPress 6.7**: Headless CMS with REST API

**Development Tools:**
- **Adminer**: Web-based MySQL management interface
- **Redis Commander**: Web-based Redis management interface

**Service Dependencies:**
```yaml
# Laravel depends on healthy MySQL, Redis, and WordPress
laravel:
  depends_on:
    mysql: {condition: service_healthy}
    redis: {condition: service_healthy}
    wordpress: {condition: service_healthy}
```

## Optional Services

**Production Services:**
- **Nginx**: Reverse proxy and SSL termination (production profile)
- **Let's Encrypt**: Automated SSL certificate management
- **Prometheus/Grafana**: Monitoring and metrics (future consideration)

**Development Extensions:**
- **Xdebug**: PHP debugging support (via environment variable)
- **Laravel Telescope**: Application monitoring (installable via Composer)
- **Laravel Horizon**: Queue monitoring (if queues implemented)

## Security

**Supported Versions:**
- Laravel 11.x with WordPress 6.4+ (LTS versions for stability)

**Vulnerability Reporting:**
1. DO NOT disclose vulnerabilities publicly
2. Email details to security@yourproject.com with reproduction steps
3. Allow 48 hours for initial response

**Authentication & Authorization:**
- **Laravel Sanctum**: API token authentication for protected endpoints
- **JWT Integration**: Shared tokens between Laravel and WordPress
- **CORS Configuration**: Specific allowed origins (no wildcards)
- **Input Validation**: Form requests for all API inputs

**Data Security:**
- **Environment Variables**: Sensitive data never committed to repository
- **Pre-commit Hooks**: gitleaks scanning prevents secret commits
- **Database Encryption**: Laravel encryption for sensitive model attributes
- **HTTPS Enforcement**: SSL termination at Nginx level in production

**Container Security:**
- **Non-root Users**: All containers run as non-root users where possible
- **Minimal Images**: Distroless or Alpine-based images for production
- **Secret Management**: Docker secrets or external secret management
- **Network Isolation**: Internal Docker networks for service communication

**Security Headers:**
```php
// Middleware for security headers
'Content-Security-Policy' => "default-src 'self'",
'X-Frame-Options' => 'DENY',
'X-Content-Type-Options' => 'nosniff',
'Referrer-Policy' => 'strict-origin-when-cross-origin'
```

## Quality Checks

**Pre-commit Validation:**
```bash
# Automated via pre-commit hooks
pre-commit run --all-files              # Run all quality checks

# Manual execution
make lint                               # All linting tools
docker-compose exec laravel vendor/bin/pint              # PHP formatting
docker-compose exec laravel vendor/bin/pint --test       # Check formatting only
docker-compose exec laravel npm run lint                 # JavaScript linting
```

**Security Scanning:**
```bash
# Secret detection
pre-commit run gitleaks --all-files

# Dependency vulnerability scanning
docker-compose exec laravel composer audit
docker-compose exec laravel npm audit
```

**Performance Validation:**
```bash
# Lighthouse CI performance budgets
docker-compose exec laravel npm run lighthouse

# PHP performance (if configured)
docker-compose exec laravel vendor/bin/phpbench run
```

## Git Workflow

**Branch Strategy:**
- **main**: Production-ready code
- **develop**: Integration branch for features
- **feature/***: Individual feature development
- **bugfix/***: Bug fixes
- **hotfix/***: Critical production fixes

**Commit Standards:**
```bash
# Conventional commits format
feat(api): add post pagination support
fix(cache): resolve Redis connection timeout
docs(readme): update installation instructions
test(e2e): add user authentication flow
```

**Quality Gates:**
```bash
# Pre-commit (automatic)
pre-commit run --all-files

# Pre-push (manual verification)
make test                               # All tests must pass
docker-compose exec laravel vendor/bin/pint --test       # Formatting check
```

## Pull Request Guidelines

**PR Requirements:**
1. **Tests**: All tests pass, new features include tests
2. **Quality**: No linting errors, code formatted with Pint
3. **Documentation**: Update relevant docs for API changes
4. **Performance**: No significant performance regressions
5. **Security**: No new security vulnerabilities introduced

**PR Template:**
```markdown
## Changes
- Brief description of changes

## Testing
- [ ] Unit tests pass
- [ ] Feature tests pass
- [ ] E2E tests pass
- [ ] Manual testing completed

## Performance
- [ ] Lighthouse scores maintained
- [ ] No significant load time regressions

## Security
- [ ] No sensitive data exposed
- [ ] Input validation implemented
- [ ] CORS policies maintained
```

## Command Patterns

**Artisan Commands:**
```php
// Create custom command
php artisan make:command SyncWordPressContent

// Example implementation
class SyncWordPressContent extends Command
{
    protected $signature = 'wordpress:sync {--clear-cache}';
    protected $description = 'Sync content from WordPress';

    public function handle(WordPressService $wpService): int
    {
        // Implementation
    }
}
```

**Service Patterns:**
```php
// Service dependency injection
class PostController extends Controller
{
    public function __construct(
        private readonly WordPressService $wpService,
        private readonly StructuredLogger $logger
    ) {}
}
```

## Configuration Access

**Laravel Config:**
```php
// Type-safe configuration access
$apiUrl = config('wordpress.api_url');
$cacheTtl = config('wordpress.cache_ttl.posts');

// Environment-specific overrides
$debugMode = config('app.debug', false);
```

**WordPress Config:**
```php
// WordPress constants (wp-config-extra.php)
define('WP_CACHE', true);
define('JWT_AUTH_SECRET_KEY', getenv('JWT_SECRET') ?: ($_ENV['JWT_SECRET'] ?? ''));
define('WP_DEBUG', (getenv('APP_DEBUG') ?: ($_ENV['APP_DEBUG'] ?? 'false')) === 'true');
```

## Architecture Notes

**Service Communication:**
```
Frontend Apps → Laravel API (8000) → WordPress CMS (8080)
                      ↓                        ↓
                  Redis Cache              MySQL Database
```

**Caching Strategy:**
- **Laravel**: Redis for application cache, sessions, and API responses
- **WordPress**: Object cache via Redis plugin for database query optimization
- **Cache Keys**: Namespaced and tagged for efficient invalidation
  - `wp_posts_{hash}`: Posts collection cache
  - `wp_post_{id}`: Individual post cache
  - `wp_categories`: Category taxonomy cache

**Data Flow:**
1. API request to Laravel endpoint
2. Check Redis cache for data
3. If cache miss, fetch from WordPress REST API
4. Transform data via Laravel API Resources
5. Cache response with appropriate TTL
6. Return JSON response to client

**Integration Patterns:**
- **Repository Pattern**: WordPressService abstracts WordPress API
- **Service Layer**: Business logic separated from controllers
- **Resource Transformers**: Consistent API response formatting
- **Structured Logging**: Observability with operation timing and metrics

**SDLC Phases:**

**Planning & Analysis:**
- Requirements gathering via GitHub Issues
- Technical spike for new integrations
- Performance budget definition

**Design & Architecture:**
- API design following RESTful principles
- Database schema design (migrations)
- Cache strategy planning

**Implementation:**
- Test-driven development with Pest
- Feature implementation with Git feature branches
- Code review via Pull Requests

**Testing & Quality:**
- Unit testing for services and models
- Feature testing for API endpoints
- E2E testing with Playwright
- Performance testing with Lighthouse CI

**Deployment:**
- Automated CI/CD via GitHub Actions
- Multi-environment support (staging/production)
- Blue-green deployment strategy (future)

**Maintenance:**
- Dependency updates via Dependabot
- Security monitoring with gitleaks
- Performance monitoring with structured logging
- Cache monitoring via Redis Commander
