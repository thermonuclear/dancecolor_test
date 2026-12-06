<?php

declare(strict_types=1);

namespace app\dto;

/**
 * Результат расчёта одной строки корзины.
 */
final class CartLineResult
{
    public function __construct(
        public readonly int $productId,
        public readonly string $name,
        public readonly int $price,
        public readonly int $qty,
        public readonly int $discountPercent,
        public readonly string $discountSource,
        public readonly int $lineTotal,
        public readonly bool $isGift,
        public readonly int $legalEntityId = 0,
    ) {
    }

    /**
     * Представление строки в API-ответе.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'product_id' => $this->productId,
            'name' => $this->name,
            'price' => $this->price,
            'qty' => $this->qty,
            'discount_percent' => $this->discountPercent,
            'discount_source' => $this->discountSource,
            'line_total' => $this->lineTotal,
            'is_gift' => $this->isGift,
        ];
    }
}
