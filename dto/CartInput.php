<?php

declare(strict_types=1);

namespace app\dto;

/**
 * Нормализованный вход расчёта корзины.
 */
final class CartInput
{
    /**
     * @param array<int, int> $items product_id => qty
     */
    public function __construct(
        public readonly ?int $customerId,
        public readonly ?string $promocode,
        public readonly string $delivery,
        public readonly array $items,
    ) {
    }
}
