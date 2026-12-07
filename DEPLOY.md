# Развёртывание

Локальная разработка и демо — автономный `docker compose` этого репозитория (порты 8085 / 3307). Общий стек `docker_obrazavarium` не используется: решение пользователя.

## (а) Docker: запуск одной командой

Требования: Docker Engine и Docker Compose Plugin. На хосте не нужны ни PHP, ни Node, ни Composer.

1. `git clone <репозиторий>` и перейти в каталог `src` (корень репозитория).
2. Windows: `start.bat`. Linux/macOS: `bash start.sh`. Эквивалент: `docker compose up -d --build`.
3. Открыть http://localhost:8085.

Что происходит внутри:

- скрипт запуска копирует `.env.example` в `.env`, если файла ещё нет (секреты в git не попадают);
- Compose собирает образы `docker/php` (PHP 8.5-fpm: pdo_mysql, zip, intl, Composer 2), `docker/nginx` (Nginx, root `/var/www/html/web`, FastCGI на `php:9000`), `docker/mysql` (MySQL 8, utf8mb4, strict mode, tz-таблицы для `Europe/Moscow`), сервис `node` (`node:22-alpine`, профиль `tools`, только для сборки фронта);
- том `.:/var/www/html` монтирует код в PHP-контейнер, `./web:/var/www/html/web:ro` — в Nginx; данные БД — в именованном томе `mysql_data`;
- entrypoint PHP (`docker/php/entrypoint.sh`) при первом запуске выполняет `composer install`, создаёт `runtime/` и `web/assets/`, применяет миграции `php yii migrate --interactive=0` (включая демо-сид), затем запускает `php-fpm`;
- здоровье MySQL проверяется healthcheck'ом, PHP стартует только после готовности БД.

Порты и параметры задаются в `.env` (см. `.env.example`): `NGINX_PORT=8085`, `MYSQL_PORT=3307`, `APP_NAME`, `YII_ENV`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`, `DB_ROOT_PASSWORD`, `COOKIE_VALIDATION_KEY`. Для продакшена обязательно заменить пароли и `COOKIE_VALIDATION_KEY` на случайные значения.

Управление: `make down` (остановить), `make clean` (`docker compose down -v`, удалит и данные БД), `make logs`, `make shell`, `make migrate`. Пересборка фронта: `docker compose run --rm node sh -c "cd frontend && npm ci && npm run build"` — результат попадёт в `web/app/`.

Перенос на другой сервер: `git clone` → скопировать свой `.env` (или дать `start.*` создать его из примера) → `start.bat` / `bash start.sh`. Состояние БД живёт в томе `mysql_data`; чтобы перенести данные, сделайте `docker compose exec mysql mysqldump -u<user> -p<password> dancecolor > dump.sql` и залейте дамп на новом сервере.

## (б) Shared-хостинг

Стек: PHP ≥ 8.2 (проверено на 8.5), MySQL 8 / MariaDB 10.6+ (проверено на MariaDB 10.11), Apache/Nginx с PHP-FPM. Убедитесь, что включены расширения `pdo_mysql`, `intl`, `zip`, `mbstring`, `openssl`, `json`.

В репозитории есть `.htaccess` в корне (переписывает запросы в `web/`, закрывает служебные каталоги и скрытые файлы, кроме `.well-known`) и `web/.htaccess` (фронт-контроллер Yii2, запрет скрытых файлов). На LITE.HOST (LiteSpeed) специфические для хостинга дополнения `web/.htaccess` — `AddHandler application/x-httpd-php-8.5 .php` и `SetEnv` (`YII_ENV`, `DB_*`, `COOKIE_VALIDATION_KEY`); именных tz-таблиц у хостера нет, поэтому `config/db.php` уже использует `+03:00`.

Если документный корень — корень проекта с ревайтом в `web/` (LiteSpeed/Apache), то `SCRIPT_NAME` становится `/web/index.php`, а `REQUEST_URI` остаётся `/api/catalog`: Yii2 выводит `baseUrl=/web`, pretty-маршруты ломаются (вместо API — SPA-заглушка), `POST /api/cart/calculate` упирается в CSRF. Решение — в host-only `config/local/web.php` задать `components.request.scriptUrl = /index.php` (проверено на map-vibe.pluton-host.ru). В Docker документный корень уже `web/`, оверрайд не нужен.

1. **Код.** Загрузите содержимое репозитория (кроме `vendor/`, `node_modules/`, `.env`, `config/local/`, `tests/_output/`) в каталог проекта. `web/` — документный корень (document root). Каталогам `config/`, `vendor/`, `runtime/`, `migrations/` не должен быть доступен прямой HTTP-доступ: при document root `web/` они уже вне корня; если хостинг отдаёт корень проекта, их закрывает корневой `.htaccess` (Nginx — локации с `deny all`). Скрытые файлы (`.env`, `.git`) тоже закрыты правилами `.htaccess`.
2. **Зависимости.** На хосте: `composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader`. В `composer.json` задан `config.platform.php = 8.5.0`: на хостинге с PHP 8.2/8.4 перед установкой уберите оверрайд (`composer config --unset platform.php`) либо загрузите уже собранный `vendor/` из Docker-окружения. dev-зависимости (Codeception, PHPStan, PHP-CS-Fixer, yii2-debug) на продакшен не нужны.
3. **БД.** Создайте базу и пользователя в панели хостинга. Параметры передайте через переменные окружения `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD` (читаются в `config/db.php`). Секреты можно положить в `config/local/web.php` и `config/local/console.php` — они не в git и автоматически подключаются конфигами.
4. **Миграции.** `php yii migrate --interactive=0` (консольное приложение `config/console.php`). Демо-сид уже входит в миграции; для чистого продакшена удалите или отключите `migrations/m261206_110000_seed_demo_data.php` и внесите свои данные.
5. **Часовой пояс.** В Docker tz-таблицы загружаются при сборке образа MySQL (`docker/mysql/Dockerfile`). `config/db.php` выполняет `SET time_zone = '+03:00'`: МСК не имеет летнего времени, поэтому оффсет равнозначен `Europe/Moscow` и работает в Docker и на shared-хостинге без tz-таблиц. Даты акций считаются по МСК и в PHP (`config/web.php`, `config/console.php`, `services/Clock.php`).
6. **Фронтенд.** Сборка локально: `cd frontend && npm ci && npm run build`, либо в Docker: `docker compose run --rm node sh -c "cd frontend && npm ci && npm run build"`. Vite пишет в `web/app/` (`frontend/vite.config.js`). Загрузите содержимое `web/app/` на хостинг в `<document_root>/app/`. `web/index.php` (`SiteController::actionIndex`) отдаёт `web/app/index.html`; если сборки нет, страница покажет заглушку.
7. **Окружение и права.** Установите `YII_ENV=prod` — `web/index.php` выведет `YII_DEBUG=false` (условие `YII_ENV_DEV || YII_ENV_TEST`), debug-модуль не подключится, schema cache в `config/db.php` включится. Если в конфиге БД остаётся `enableSchemaCache = true`, на хостинге нужен настроенный component `cache` (файловый/Redis/APCu) в `config/local/web.php` и `config/local/console.php`; иначе отключите `enableSchemaCache`. Каталог `runtime/` должен быть доступен для записи PHP-процессу; `web/assets/` — тоже. `COOKIE_VALIDATION_KEY` задайте длинной случайной строкой.

Проверка после выкладки: `GET /` отдаёт HTML корзины, `GET /api/catalog` — JSON, `POST /api/cart/calculate` считает корзину, `curl -o /dev/null -w '%{http_code}' https://<домен>/` — 200.

## Локальная разработка

Только автономный compose репозитория: `start.bat` / `bash start.sh` → http://localhost:8085, MySQL на `localhost:3307`. Команды разработки — из README (`make check`, `make test`, `make fix`, `make stan`). Общий стек `e:\dev\new_disc\projects\obrazavarium\docker_obrazavarium\` сознательно не подключается (решение пользователя); код и миграции вносятся в этот репозиторий и проверяются через его compose.
