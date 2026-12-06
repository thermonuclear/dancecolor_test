<?php

declare(strict_types=1);

namespace app\repositories;

use DateTimeImmutable;

/**
 * Контракт запросов акций.
 */
interface PromotionRepositoryInterface
{
    /**
     * @return array<int, int>
     */
    public function findActivePercentByCategory(DateTimeImmutable $now): array;
}
