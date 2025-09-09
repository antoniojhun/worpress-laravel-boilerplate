# Laravel-WordPress Boilerplate Makefile
# Inspired by best practices from rappasoft/laravel-boilerplate and roots/bedrock

.PHONY: help install start stop restart clean test lint deploy

# Colors for output
GREEN := \033[0;32m
YELLOW := \033[0;33m
RED := \033[0;31m
NC := \033[0m # No Color

#--------------------------------------------------------------------------
# Default target - show help
#--------------------------------------------------------------------------
help: ## Show this help message
	@echo "$(GREEN)Laravel-WordPress Boilerplate Commands$(NC)"
	@echo ""
	@grep -E '^[a-zA-Z_-]+:.*?## .*$$' $(MAKEFILE_LIST) | sort | awk 'BEGIN {FS = ":.*?## "}; {printf "$(YELLOW)%-20s$(NC) %s\n", $$1, $$2}'
	@echo ""
	@echo "$(GREEN)Git Hooks Quick Start:$(NC)"
	@echo "  make setup-hooks      # Install pre-commit hooks"
	@echo "  make pre-commit       # Run all quality checks"

#--------------------------------------------------------------------------
# Setup & Installation
#--------------------------------------------------------------------------
install: ## Initial project setup
	@echo "$(GREEN)Setting up Laravel-WordPress Boilerplate...$(NC)"
	@cp -n .env.example .env || true
	@docker-compose --profile development build
	@docker-compose --profile development up -d
	@docker-compose --profile development exec api composer install
	@docker-compose --profile development exec api php artisan key:generate
	@docker-compose --profile development exec api npm install
	@docker-compose --profile development exec api npm run build
	@$(MAKE) setup-hooks
	@echo "$(GREEN)✓ Installation complete!$(NC)"
	@echo "Laravel: http://localhost:8000"
	@echo "WordPress: http://localhost:8080"

setup-hooks: ## Setup git hooks (pre-commit)
	@echo "$(GREEN)Setting up git hooks...$(NC)"
	@if ! command -v pre-commit &> /dev/null; then \
		if command -v python3 &> /dev/null && python3 -m pip show pre-commit &> /dev/null 2>&1; then \
			echo "$(YELLOW)Pre-commit found via pip, using python3 -m pre_commit$(NC)"; \
			if python3 -m pre_commit install --install-hooks; then \
				echo "$(GREEN)✓ Git hooks installed via python3$(NC)"; \
			else \
				echo "$(RED)✗ Failed to install hooks via python3$(NC)" && exit 1; \
			fi; \
		else \
			echo "$(YELLOW)Installing pre-commit...$(NC)"; \
			if command -v pip3 &> /dev/null; then \
				echo "$(YELLOW)Attempting pip3 installation...$(NC)"; \
				if pip3 install --user pre-commit; then \
					echo "$(GREEN)✓ Pre-commit installed via pip3$(NC)"; \
					if pre-commit install --install-hooks; then \
						echo "$(GREEN)✓ Git hooks installed$(NC)"; \
					else \
						echo "$(RED)✗ Failed to install hooks after pip3 install$(NC)" && exit 1; \
					fi; \
				elif command -v brew &> /dev/null; then \
					echo "$(YELLOW)pip3 failed, attempting brew installation...$(NC)"; \
					if brew install pre-commit; then \
						echo "$(GREEN)✓ Pre-commit installed via brew$(NC)"; \
						if pre-commit install --install-hooks; then \
							echo "$(GREEN)✓ Git hooks installed$(NC)"; \
						else \
							echo "$(RED)✗ Failed to install hooks after brew install$(NC)" && exit 1; \
						fi; \
					else \
						echo "$(RED)✗ All installation methods failed$(NC)"; \
						echo "$(YELLOW)Please install pre-commit manually:$(NC)"; \
						echo "  - pip3 install --user pre-commit"; \
						echo "  - brew install pre-commit"; \
						echo "  - Visit: https://pre-commit.com/#installation"; \
						exit 1; \
					fi; \
				else \
					echo "$(RED)✗ Neither pip3 nor brew available$(NC)"; \
					echo "$(YELLOW)Please install pre-commit manually:$(NC)"; \
					echo "  - pip3 install --user pre-commit"; \
					echo "  - Visit: https://pre-commit.com/#installation"; \
					exit 1; \
				fi; \
			else \
				echo "$(RED)✗ pip3 not available$(NC)"; \
				echo "$(YELLOW)Please install pre-commit manually:$(NC)"; \
				echo "  - Visit: https://pre-commit.com/#installation"; \
				exit 1; \
			fi; \
		fi \
	else \
		echo "$(YELLOW)Pre-commit already installed, configuring hooks...$(NC)"; \
		if pre-commit install --install-hooks; then \
			echo "$(GREEN)✓ Git hooks configured$(NC)"; \
		else \
			echo "$(RED)✗ Failed to configure git hooks$(NC)" && exit 1; \
		fi; \
	fi
	@echo "$(GREEN)✓ Git hooks setup complete!$(NC)"

fresh: ## Fresh installation (warning: destroys data)
	@echo "$(RED)Warning: This will destroy all data!$(NC)"
	@read -p "Are you sure? (y/N) " -n 1 -r; \
	if [[ $$REPLY =~ ^[Yy]$$ ]]; then \
		$(MAKE) clean && $(MAKE) install; \
	fi

#--------------------------------------------------------------------------
# Docker Management
#--------------------------------------------------------------------------
start: ## Start all services
	@echo "$(GREEN)Starting services...$(NC)"
	@docker-compose --profile development up -d
	@docker-compose --profile development ps

stop: ## Stop all services
	@echo "$(YELLOW)Stopping services...$(NC)"
	@docker-compose --profile development stop

restart: ## Restart all services
	@$(MAKE) stop
	@$(MAKE) start

logs: ## Show container logs
	@docker-compose logs -f

shell-laravel: ## Open Laravel container shell
	@docker-compose --profile development exec api bash

shell-wordpress: ## Open WordPress container shell
	@docker-compose --profile development exec wordpress bash

shell-mysql: ## Open MySQL shell
	@docker-compose --profile development exec mysql mysql -u root -p

#--------------------------------------------------------------------------
# Development
#--------------------------------------------------------------------------
dev: ## Start development environment
	@docker-compose up -d
	@docker-compose exec api npm run dev

watch: ## Start asset watching
	@docker-compose exec api npm run dev

build-assets: ## Build production assets
	@docker-compose exec api npm run build

#--------------------------------------------------------------------------
# Testing
#--------------------------------------------------------------------------
test: ## Run all tests
	@echo "$(GREEN)Running tests...$(NC)"
	@docker-compose exec api vendor/bin/pest
	@docker-compose exec api npx playwright test

test-php: ## Run PHP tests
	@docker-compose exec api vendor/bin/pest

test-php-coverage: ## Run PHP tests with coverage
	@docker-compose exec api vendor/bin/pest --coverage

test-e2e: ## Run E2E tests
	@docker-compose exec api npx playwright test

test-lighthouse: ## Run Lighthouse performance tests
	@docker-compose exec api npm run lighthouse

#--------------------------------------------------------------------------
# Code Quality
#--------------------------------------------------------------------------
lint: ## Run all linters
	@echo "$(GREEN)Running linters...$(NC)"
	@docker-compose exec api vendor/bin/pint
	@docker-compose exec api npm run lint

lint-php: ## Run PHP linter
	@docker-compose exec api vendor/bin/pint

lint-js: ## Run JavaScript linter
	@docker-compose exec api npm run lint

format: ## Auto-fix code formatting
	@docker-compose exec api vendor/bin/pint
	@docker-compose exec api npm run format

pre-commit: ## Run pre-commit hooks on all files
	@if command -v pre-commit &> /dev/null; then \
		pre-commit run --all-files; \
	elif command -v python3 &> /dev/null && python3 -m pip show pre-commit &> /dev/null; then \
		python3 -m pre_commit run --all-files; \
	else \
		echo "$(RED)Pre-commit not installed. Run 'make setup-hooks' first$(NC)"; \
		exit 1; \
	fi

pre-commit-install: ## Install pre-commit hooks
	@$(MAKE) setup-hooks

pre-commit-update: ## Update pre-commit hooks to latest versions
	@echo "$(GREEN)Updating pre-commit hooks...$(NC)"
	@if command -v pre-commit &> /dev/null; then \
		pre-commit autoupdate; \
	else \
		python3 -m pre_commit autoupdate; \
	fi
	@echo "$(GREEN)✓ Hooks updated!$(NC)"

pre-commit-run: ## Run pre-commit on staged files only
	@if command -v pre-commit &> /dev/null; then \
		pre-commit run; \
	elif command -v python3 &> /dev/null && python3 -m pip show pre-commit &> /dev/null; then \
		python3 -m pre_commit run; \
	else \
		echo "$(RED)Pre-commit not installed. Run 'make setup-hooks' first$(NC)"; \
		exit 1; \
	fi

#--------------------------------------------------------------------------
# Database
#--------------------------------------------------------------------------
migrate: ## Run database migrations
	@docker-compose exec api php artisan migrate

migrate-fresh: ## Fresh migration (warning: destroys data)
	@docker-compose exec api php artisan migrate:fresh --seed

seed: ## Run database seeders
	@docker-compose exec api php artisan db:seed

#--------------------------------------------------------------------------
# Cache Management
#--------------------------------------------------------------------------
cache-clear: ## Clear all caches
	@echo "$(GREEN)Clearing caches...$(NC)"
	@docker-compose exec api php artisan cache:clear
	@docker-compose exec api php artisan config:clear
	@docker-compose exec api php artisan route:clear
	@docker-compose exec api php artisan view:clear

optimize: ## Optimize for production
	@docker-compose exec api php artisan config:cache
	@docker-compose exec api php artisan route:cache
	@docker-compose exec api php artisan view:cache

#--------------------------------------------------------------------------
# WordPress Management
#--------------------------------------------------------------------------
wp-cli: ## Run WP-CLI command (usage: make wp-cli cmd="plugin list")
	@docker-compose exec wordpress wp $(cmd)

wp-update: ## Update WordPress core, plugins, and themes
	@docker-compose exec wordpress wp core update
	@docker-compose exec wordpress wp plugin update --all
	@docker-compose exec wordpress wp theme update --all

wp-install-plugins: ## Install required WordPress plugins
	@docker-compose exec wordpress bash /usr/local/bin/install-plugins.sh

#--------------------------------------------------------------------------
# Deployment
#--------------------------------------------------------------------------
deploy-staging: ## Deploy to staging
	@echo "$(GREEN)Deploying to staging...$(NC)"
	@git push origin staging
	@echo "Check GitHub Actions for deployment status"

deploy-production: ## Deploy to production
	@echo "$(RED)Deploying to production...$(NC)"
	@read -p "Are you sure? (y/N) " -n 1 -r; \
	if [[ $$REPLY =~ ^[Yy]$$ ]]; then \
		git push origin main; \
		echo "Check GitHub Actions for deployment status"; \
	fi

#--------------------------------------------------------------------------
# Maintenance
#--------------------------------------------------------------------------
clean: ## Clean up everything (containers, volumes, files)
	@echo "$(RED)Cleaning up...$(NC)"
	@docker-compose down -v
	@rm -rf src/laravel/vendor
	@rm -rf src/laravel/node_modules
	@rm -rf src/laravel/storage/app/public/*
	@rm -rf src/laravel/storage/logs/*
	@rm -rf src/laravel/storage/framework/cache/*
	@rm -rf src/laravel/storage/framework/sessions/*
	@rm -rf src/laravel/storage/framework/views/*
	@echo "$(GREEN)✓ Cleanup complete$(NC)"

backup: ## Backup databases
	@echo "$(GREEN)Creating backups...$(NC)"
	@mkdir -p backups
	@docker-compose exec mysql mysqldump -u root -p laravel > backups/laravel_$$(date +%Y%m%d_%H%M%S).sql
	@docker-compose exec mysql mysqldump -u root -p wordpress > backups/wordpress_$$(date +%Y%m%d_%H%M%S).sql
	@echo "$(GREEN)✓ Backups created in ./backups/$(NC)"

#--------------------------------------------------------------------------
# Utilities
#--------------------------------------------------------------------------
status: ## Show service status
	@docker-compose ps

health: ## Check service health
	@curl -s http://localhost:8000/api/health | jq '.' || echo "Laravel API not responding"
	@curl -s http://localhost:8080/wp-json/wp/v2/posts | jq '.' || echo "WordPress API not responding"

info: ## Show project information
	@echo "$(GREEN)Laravel-WordPress Boilerplate$(NC)"
	@echo "=============================="
	@echo "Laravel: http://localhost:8000"
	@echo "WordPress: http://localhost:8080"
	@echo "MySQL: localhost:3306"
	@echo "Redis: localhost:6379"
	@echo ""
	@echo "Run 'make help' for available commands"
