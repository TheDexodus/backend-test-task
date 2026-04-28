USER_ID=$(shell id -u)

DC = @USER_ID=$(USER_ID) docker compose
DC_RUN = ${DC} run --rm sio_test
DC_EXEC = ${DC} exec sio_test

PHONY: help
.DEFAULT_GOAL := help

help: ## This help.
	@awk 'BEGIN {FS = ":.*?## "} /^[a-zA-Z_-]+:.*?## / {printf "\033[36m%-30s\033[0m %s\n", $$1, $$2}' $(MAKEFILE_LIST)

init: down build install up success-message console ## Initialize environment

build: ## Build services.
	${DC} build $(c)

up: ## Create and start services.
	${DC} up -d $(c)

stop: ## Stop services.
	${DC} stop $(c)

start: ## Start services.
	${DC} start $(c)

down: ## Stop and remove containers and volumes.
	${DC} down -v $(c)

restart: stop start ## Restart services.

console: ## Login in console.
	${DC_EXEC} /bin/bash

install: ## Install dependencies without running the whole application.
	${DC_RUN} composer install

migrate: ## Apply Doctrine migrations.
	${DC_EXEC} bin/console doctrine:migrations:migrate --no-interaction

fixtures: ## Load Doctrine fixtures (purges existing data).
	${DC_EXEC} bin/console doctrine:fixtures:load --no-interaction

test: ## Run PHPUnit test suite. Pass extra args via c= (e.g. make test c=--testdox).
	${DC_RUN} ./vendor/bin/phpunit $(c)

phpstan: ## Run PHPStan static analysis.
	${DC_RUN} ./vendor/bin/phpstan analyse --memory-limit=512M $(c)

cs: ## Check coding style with PHP-CS-Fixer (no changes).
	${DC_RUN} ./vendor/bin/php-cs-fixer fix --dry-run --diff $(c)

cs-fix: ## Apply coding-style fixes with PHP-CS-Fixer.
	${DC_RUN} ./vendor/bin/php-cs-fixer fix $(c)

qa: cs phpstan test ## Run full QA suite: cs check, phpstan, tests.

success-message:
	@echo "You can now access the application at http://localhost:8337"
	@echo "Good luck! 🚀"