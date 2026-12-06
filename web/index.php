<?php

declare(strict_types=1);

use yii\web\Application;

defined('YII_ENV') or define('YII_ENV', getenv('YII_ENV') ?: 'prod');
defined('YII_ENV_DEV') or define('YII_ENV_DEV', YII_ENV === 'dev');
defined('YII_ENV_TEST') or define('YII_ENV_TEST', YII_ENV === 'test');
defined('YII_ENV_PROD') or define('YII_ENV_PROD', YII_ENV === 'prod');
defined('YII_DEBUG') or define('YII_DEBUG', YII_ENV_DEV || YII_ENV_TEST);

require dirname(__DIR__) . '/vendor/autoload.php';
require dirname(__DIR__) . '/vendor/yiisoft/yii2/Yii.php';

$config = require dirname(__DIR__) . '/config/web.php';

(new Application($config))->run();
