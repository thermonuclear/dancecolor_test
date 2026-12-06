<?php

declare(strict_types=1);

namespace app\services;

use app\dto\GiftProduct;

/**
 * Подарок один на заказ, порог считается от суммы до скидок.
 */
final class GiftResolver
{
    public function resolve(int $subtotalRaw, int $threshold, ?GiftProduct $giftProduct): ?GiftProduct
    {
        if ($giftProduct === null || $subtotalRaw < $threshold) {
            return null;
        }

        return $giftProduct;
    }
}
