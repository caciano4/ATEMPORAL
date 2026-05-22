.PHONY: build up down sh php composer test

build:
	docker compose build

up:
	docker compose up -d

down:
	docker compose down

sh:
	docker compose run --rm php sh

php:
	docker compose run --rm php php $(ARGS)

composer:
	docker compose run --rm php composer $(ARGS)

test:
	docker compose run --rm php vendor/bin/phpunit
