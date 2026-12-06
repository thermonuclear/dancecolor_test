<?php

declare(strict_types=1);

use yii\debug\Module as DebugModule;
use yii\helpers\ArrayHelper;

$params = require __DIR__ . '/params.php';
$db = require __DIR__ . '/db.php';

/**
 * Веб-приложение: общая конфигурация для dev/prod, локальные переопределения — в config/local/.
 */
$config = [
    'id' => 'dancecolor',
    'basePath' => dirname(__DIR__),
    'vendorPath' => dirname(__DIR__) . '/vendor',
    'runtimePath' => dirname(__DIR__) . '/runtime',
    'language' => 'ru-RU',
    'timeZone' => 'Europe/Moscow',
    'components' => [
        'request' => [
            'cookieValidationKey' => getenv('COOKIE_VALIDATION_KEY') ?: '',
            'csrfCookie' => ['httpOnly' => true],
        ],
        'db' => $db,
        'response' => ['format' => yii\web\Response::FORMAT_HTML],
        'errorHandler' => [
            'errorAction' => null,
        ],
        'log' => [
            'traceLevel' => YII_DEBUG ? 3 : 0,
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

if (YII_ENV_DEV) {
    $config['bootstrap'][] = 'debug';
    $config['modules']['debug'] = [
        'class' => DebugModule::class,
        'allowedIPs' => ['127.0.0.1', '::1'],
    ];
}

// Локальные секреты и переопределения не попадают в репозиторий.
$localFile = __DIR__ . '/local/web.php';
if (is_file($localFile)) {
    $config = ArrayHelper::merge($config, require $localFile);
}

return $config;
