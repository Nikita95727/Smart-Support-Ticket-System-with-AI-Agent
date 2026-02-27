.PHONY: up down test test-docker smoke build migrate

up:
	docker compose up -d

down:
	docker compose down

build:
	docker compose build

migrate:
	docker compose exec app php artisan migrate --force

test:
	php artisan test

test-docker:
	docker compose exec app php artisan test

smoke:
	@./scripts/docker-smoke-test.sh
