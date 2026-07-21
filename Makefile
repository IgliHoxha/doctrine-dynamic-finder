# Convenience wrappers over the dev toolchain. The dev tools are called through
# ./vendor/bin directly because the `composer` alias is not reliable on the dev host
# (see CLAUDE.md, Execution Environment). Override COMPOSER for the install target, e.g.
#   make install COMPOSER="php composer.phar"

COMPOSER ?= composer
PHP      ?= php
BIN      := ./vendor/bin

.DEFAULT_GOAL := help
.PHONY: help install test phpstan cs format check bench

help: ## Show this help
	@grep -E '^[a-zA-Z_-]+:.*?## .*$$' $(MAKEFILE_LIST) \
		| awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-10s\033[0m %s\n", $$1, $$2}'

install: ## Install Composer dependencies
	$(COMPOSER) install

test: ## Run the PHPUnit suite (unit + functional)
	$(BIN)/phpunit

phpstan: ## Run static analysis (PHPStan level 8)
	$(BIN)/phpstan analyse

cs: ## Check code style without changing files
	$(BIN)/php-cs-fixer fix --dry-run --diff

format: ## Apply code style fixes in place
	$(BIN)/php-cs-fixer fix

check: cs phpstan test ## Run style check, static analysis and tests

bench: ## Run the parser micro-benchmark (dev FYI, not a gate)
	$(PHP) bin/benchmark-parser.php
