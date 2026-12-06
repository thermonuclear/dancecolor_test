.PHONY: up down restart logs shell migrate test fix fix-check stan check clean

up:
	docker compose up -d --build

down:
	docker compose down

restart:
	docker compose restart

logs:
	docker compose logs -f

shell:
	docker compose exec php bash

migrate:
	docker compose exec -T php php yii migrate --interactive=0

test:
	docker compose exec -T php vendor/bin/codecept run

fix:
	docker compose exec -T php vendor/bin/php-cs-fixer fix

fix-check:
	docker compose exec -T php vendor/bin/php-cs-fixer fix --dry-run --diff

stan:
	docker compose exec -T php vendor/bin/phpstan analyse --no-progress

check: fix-check stan test

clean:
	docker compose down -v
