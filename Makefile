.DEFAULT_GOAL := help

.PHONY: help start install build up down restart ps logs sh console cc db-update phem check test stan version

DC  = docker compose -f etc/docker/compose.yaml
PHP = $(DC) exec admin

# The kernel context of the console commands: admin or api.
k ?= admin

help: ## Show this help
	@grep -E '^[a-z-]+:.*## ' $(MAKEFILE_LIST) | awk -F ':.*## ' '{printf "  \033[36m%-10s\033[0m %s\n", $$1, $$2}'

start: up install db-update ## Install, start the app and update the database: the one command to start work

install: ## Install the PHP dependencies
	$(PHP) composer install

build: ## Build the images (FrankenPHP from PR #2636, plus mbstring and Composer)
	$(DC) build

up: ## Start the apps: admin (http://admin.store.localhost:8000) and api (http://api.store.localhost:8000)
	$(DC) up -d --wait --remove-orphans

down: ## Stop the app
	$(DC) down

restart: down up ## Restart the app

ps: ## Show the containers
	$(DC) ps

logs: ## Follow the logs
	$(DC) logs -f

sh: ## Open a shell in the admin container
	$(PHP) bash

console: ## Run a Symfony command in a kernel context: make console c="about" k=api
	$(PHP) php bin/console $(c) --kernel $(k)

cc: ## Clear the Symfony cache of a kernel context: make cc k=api
	$(PHP) php bin/console cache:clear --kernel $(k)

db-update: ## Update the database schema from the entity mappings
	$(PHP) mkdir -p var/data
	$(PHP) php bin/console doctrine:schema:update --force

phem: ## Compile the .phem files of the admin context to var/phem
	$(PHP) vendor/bin/phemc build context/admin/src

check: ## Check the .phem files of the admin context
	$(PHP) vendor/bin/phemc check context/admin/src

test: phem ## Compile the .phem files and run the tests: make test a="--filter ProductTest"
	$(PHP) php bin/phpunit $(a)

stan: ## Run PHPStan
	$(PHP) php vendor/bin/phpstan analyse -c etc/phpstan/phpstan.dist.neon $(a)

version: ## Show the FrankenPHP version
	$(PHP) frankenphp version
