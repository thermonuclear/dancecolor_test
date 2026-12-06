<?php

declare(strict_types=1);

/**
 * Объявления констант Yii только для статического анализа (значения неизвестны).
 */
define('YII_ENV', (string) (getenv('YII_ENV') ?: 'test'));
define('YII_ENV_DEV', YII_ENV === 'dev');
define('YII_ENV_TEST', YII_ENV === 'test');
define('YII_ENV_PROD', YII_ENV === 'prod');
define('YII_DEBUG', YII_ENV !== 'prod');
