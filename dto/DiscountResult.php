<?php

declare(strict_types=1);

namespace app\dto;

/**
 * Итоговый процент скидки строки и его источник.
 */
final class DiscountResult
{
    public function __construct(
        public readonly int $percent,
        public readonly string $source,
    ) {
    }
}
