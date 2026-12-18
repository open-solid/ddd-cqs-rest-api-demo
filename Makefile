.DEFAULT_GOAL := help

.PHONY: help start install build certs up down restart worker ps logs sh console cc db-update phem check classes test stan version

DC  = docker compose -f etc/docker/compose.yaml
PHP = $(DC) exec admin

# The certificate of the proxy for the HTTPS subdomains.
CERT = etc/docker/proxy/certs/store.localhost.pem

# The packages. A worker of the admin and api servers cannot start without them.
VENDOR = vendor/autoload_runtime.php

# The kernel context of the console commands: admin or api.
k ?= admin

help: ## Show this help
	@grep -E '^[a-z-]+:.*## ' $(MAKEFILE_LIST) | awk -F ':.*## ' '{printf "  \033[36m%-10s\033[0m %s\n", $$1, $$2}'

start: up install db-update ## Install, start the app and update the database: the one command to start work

install: ## Install the PHP dependencies
	$(PHP) composer install

build: ## Build the app image (the stable FrankenPHP image, plus mbstring, pcntl, zip and Composer)
	$(DC) build

certs: $(CERT) ## Create the HTTPS certificate of the proxy with mkcert, when it does not exist

$(CERT):
	@command -v mkcert >/dev/null || { echo "mkcert is not installed. Install it and run \"mkcert -install\": https://github.com/FiloSottile/mkcert"; exit 1; }
	@mkdir -p $(@D)
	mkcert -cert-file $@ -key-file $(@:.pem=-key.pem) "*.store.localhost"

$(VENDOR):
	$(DC) run --rm --no-deps --entrypoint composer admin install

up: certs $(VENDOR) ## Start the apps: admin (https://admin.store.localhost) and api (https://api.store.localhost)
	$(DC) up -d --wait --remove-orphans

down: ## Stop the app
	$(DC) down

restart: down up ## Restart the app

worker: ## Start the Messenger worker again, after a change of a subscriber or of its command
	$(DC) restart messenger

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

check: classes ## Check the .phem files and the Tailwind classes of the admin context
	$(PHP) vendor/bin/phemc check context/admin/src

classes: ## Check that each Tailwind class has its canonical form: make classes a=--fix writes it
	$(PHP) php etc/tailwind/classes.php $(a)

test: phem ## Compile the .phem files and run the tests: make test a="--filter ProductTest"
	$(PHP) php bin/phpunit $(a)

stan: ## Run PHPStan
	$(PHP) php vendor/bin/phpstan analyse -c etc/phpstan/phpstan.dist.neon $(a)

version: ## Show the FrankenPHP version
	$(PHP) frankenphp version
