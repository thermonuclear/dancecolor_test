<?php

declare(strict_types=1);

use yii\helpers\ArrayHelper;

$params = require __DIR__ . '/params.php';
$db = require __DIR__ . '/db.php';

/**
 * Консольное приложение: миграции и служебные команды.
 */
$config = [
    'id' => 'dancecolor-console',
    'basePath' => dirname(__DIR__),
    'vendorPath' => dirname(__DIR__) . '/vendor',
    'runtimePath' => dirname(__DIR__) . '/runtime',
    'language' => 'ru-RU',
    'timeZone' => 'Europe/Moscow',
    'components' => [
        'db' => $db,
        'log' => [
            'targets' => [
                [
                    'class' => yii\log\FileTarget::class,
                    'levels' => ['error', 'warning'],
                ],
            ],
        ],
    ],
    'params' => $params,
];

$localFile = __DIR__ . '/local/console.php';
if (is_file($localFile)) {
    $config = ArrayHelper::merge($config, require $localFile);
}

return $config;
