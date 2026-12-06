<?php

declare(strict_types=1);

use yii\web\Application;

defined('YII_ENV') or define('YII_ENV', 'test');
defined('YII_ENV_DEV') or define('YII_ENV_DEV', false);
defined('YII_ENV_TEST') or define('YII_ENV_TEST', true);
defined('YII_ENV_PROD') or define('YII_ENV_PROD', false);
defined('YII_DEBUG') or define('YII_DEBUG', true);

require dirname(__DIR__) . '/vendor/autoload.php';
require dirname(__DIR__) . '/vendor/yiisoft/yii2/Yii.php';

$config = require dirname(__DIR__) . '/config/test.php';

(new Application($config))->run();
