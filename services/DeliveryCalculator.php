<?php

declare(strict_types=1);

namespace app\services;

use app\dto\DeliveryResult;

/**
 * Доставка: экспресс всегда платный, стандарт бесплатен от порога (сумма до скидок).
 */
final class DeliveryCalculator
{
    public function calculate(
        string $method,
        int $subtotalRaw,
        int $standardCost,
        int $expressCost,
        int $freeThreshold,
    ): DeliveryResult {
        if ($method === 'express') {
            return new DeliveryResult('express', $expressCost, false);
        }

        $isFree = $subtotalRaw >= $freeThreshold;

        return new DeliveryResult('standard', $isFree ? 0 : $standardCost, $isFree);
    }
}
