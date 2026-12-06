# Правила работы с репозиторием (dancecolor)

## Стек

- PHP 8.5 (допускается 8.4), Yii2 basic (бойлерплейт вычищен), MySQL 8.
- Тесты: Codeception (suites `unit`, `api`). Статика: PHPStan level 8. Стиль: PHP-CS-Fixer, PSR-12.
- Фронтенд: Vue 3 Composition API + Vite, сборка в `web/app`, запросы к API через ajax.
- Локальный запуск: автономный `docker compose` (порты 8085 / 3307), всё через Docker — на хосте PHP нет.

## Архитектура

Поток запроса: `controllers → forms → services → repositories → ActiveRecord`.

- Контроллеры тонкие: разбор запроса, вызов формы и сервиса, JSON-ответ. **Никаких обращений к БД из контроллеров.**
- `forms/` — валидация входа (`yii\base\Model`), `dto/` — объекты передачи данных, `services/` — правила расчёта.
- `repositories/` — все запросы к БД, `models/` — ActiveRecord только для маппинга и связей.
- DI через конструкторы и контейнер Yii; время (`Clock`) инъектируется, тесты не зависят от «сегодня».
- DRY, KISS. Секреты только в `.env` / `config/local/` (в git не попадают).

## Стиль кода

- PSR-12, обязательные type hints и return types там, где это возможно.
- Комментарии на русском, кратко: что делает класс/метод. Никаких пространных объяснений в коде — решения описываются в README.
- Строгие сравнения (`===`), `declare(strict_types=1);` в новых PHP-файлах.

## Команды

```bash
docker compose up -d --build          # запуск: vendor + миграции ставит entrypoint
docker compose exec php php yii migrate --interactive=0
docker compose exec php vendor/bin/codecept run
docker compose exec php vendor/bin/phpstan analyse --no-progress
docker compose exec php vendor/bin/php-cs-fixer fix --dry-run --diff
make test / make fix / make stan      # см. Makefile
```

## Дисциплина коммитов

- Один этап плана — один осмысленный коммит на русском языке.
- Коммитить по ходу работы, не одним коммитом в конце.
- В коммит не попадают `vendor/`, `node_modules/`, `.env`, `web/app/`, артефакты тестов.
