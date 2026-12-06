<?php

declare(strict_types=1);

/**
 * Конфигурация для Codeception: та же конфигурация, что и у веб-приложения.
 */
$config = require __DIR__ . '/web.php';

$config['id'] = 'dancecolor-test';
// Тестовый ключ валидации cookie — не секрет, фолбэк нужен только для запуска тестов.
$config['components']['request']['cookieValidationKey'] = getenv('COOKIE_VALIDATION_KEY_TEST') ?: 'codeception-test-key';
$config['components']['request']['enableCsrfValidation'] = false;
$config['components']['request']['parsers'] = [
    'application/json' => yii\web\JsonParser::class,
];

return $config;
