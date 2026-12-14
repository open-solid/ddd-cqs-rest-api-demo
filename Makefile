.DEFAULT_GOAL := help
.PHONY: help start install build up down restart ps logs sh console cc db-update test stan version

DC  = docker compose -f etc/docker/compose.yaml
PHP = $(DC) exec php

help: ## Show this help
	@grep -E '^[a-z-]+:.*## ' $(MAKEFILE_LIST) | awk -F ':.*## ' '{printf "  \033[36m%-10s\033[0m %s\n", $$1, $$2}'

start: up install db-update ## Install, start the app and update the database: the one command to start work

install: ## Install the PHP dependencies
	$(PHP) composer install

build: ## Build the images (FrankenPHP from PR #2636, plus mbstring and Composer)
	$(DC) build

up: ## Start the app (http://localhost:8080)
	$(DC) up -d --wait

down: ## Stop the app
	$(DC) down

restart: down up ## Restart the app

ps: ## Show the containers
	$(DC) ps

logs: ## Follow the logs
	$(DC) logs -f

sh: ## Open a shell in the php container
	$(PHP) bash

console: ## Run a Symfony command: make console c="about"
	$(PHP) php bin/console $(c)

cc: ## Clear the Symfony cache
	$(PHP) php bin/console cache:clear

db-update: ## Update the database schema from the entity mappings
	$(PHP) mkdir -p var/data
	$(PHP) php bin/console doctrine:schema:update --force

test: ## Run the tests: make test a="--filter ProductTest"
	$(PHP) php bin/phpunit $(a)

stan: ## Run PHPStan
	$(PHP) php vendor/bin/phpstan analyse -c etc/phpstan/phpstan.dist.neon $(a)

version: ## Show the FrankenPHP version
	$(PHP) frankenphp version
