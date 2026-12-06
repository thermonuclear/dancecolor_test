<?php

declare(strict_types=1);

namespace app\repositories;

use app\models\Promocode;

/**
 * Контракт запросов промокодов.
 */
interface PromocodeRepositoryInterface
{
    public function findByCode(string $code): ?Promocode;
}
