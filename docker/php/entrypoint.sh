#!/bin/sh
# Первый запуск: ставит зависимости и применяет миграции, затем запускает php-fpm.
set -e

cd /var/www/html

if [ ! -d vendor/yiisoft/yii2 ]; then
    echo "[entrypoint] Установка зависимостей Composer"
    composer install --no-interaction --prefer-dist --no-progress
fi

mkdir -p runtime web/assets

if [ -f yii ]; then
    echo "[entrypoint] Применение миграций"
    php yii migrate --interactive=0
fi

exec "$@"
