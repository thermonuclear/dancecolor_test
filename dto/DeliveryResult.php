<?php

declare(strict_types=1);

namespace app\dto;

/**
 * Стоимость доставки и признак бесплатной доставки.
 */
final class DeliveryResult
{
    public function __construct(
        public readonly string $method,
        public readonly int $cost,
        public readonly bool $isFree,
    ) {
    }

    /**
     * @return array{method: string, cost: int, is_free: bool}
     */
    public function toArray(): array
    {
        return [
            'method' => $this->method,
            'cost' => $this->cost,
            'is_free' => $this->isFree,
        ];
    }
}
