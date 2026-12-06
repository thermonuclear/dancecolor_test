<?php

declare(strict_types=1);

namespace app\tests;

/**
 * Актёр API-тестов.
 */
class ApiTester extends \Codeception\Actor
{
    use _generated\ApiTesterActions;
}
