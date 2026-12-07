<?php

declare(strict_types=1);

use yii\db\Connection;

/**
 * Подключение к MySQL. Параметры приходят из окружения (см. .env.example).
 * Сессионная time_zone — +03:00 (МСК без летнего времени): числовой оффсет работает и в Docker, и на shared-хостинге без tz-таблиц.
 */
$host = getenv('DB_HOST') ?: 'mysql';
$port = getenv('DB_PORT') ?: '3306';
$name = getenv('DB_NAME') ?: 'dancecolor';
$user = getenv('DB_USER') ?: 'dancecolor';
$password = getenv('DB_PASSWORD') ?: '';

return [
    'class' => Connection::class,
    'dsn' => "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4",
    'username' => $user,
    'password' => $password,
    'charset' => 'utf8mb4',
    'tablePrefix' => '',
    'enableSchemaCache' => defined('YII_ENV_PROD') && YII_ENV_PROD,
    'schemaCacheDuration' => 3600,
    'on afterOpen' => static function (yii\base\Event $event): void {
        /** @var Connection $connection */
        $connection = $event->sender;
        $connection->createCommand("SET time_zone = '+03:00'")->execute();
    },
];
