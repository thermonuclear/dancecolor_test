<?php

declare(strict_types=1);

namespace app\dto;

/**
 * Товар-подарок для расчёта (без обращения к БД в сервисах).
 */
final class GiftProduct
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
    ) {
    }

    /**
     * @return array{product_id: int, name: string}
     */
    public function toArray(): array
    {
        return [
            'product_id' => $this->id,
            'name' => $this->name,
        ];
    }
}
