<?php

declare(strict_types=1);

namespace app\dto;

/**
 * Платёж одному юрлицу.
 */
final class Payment
{
    public function __construct(
        public readonly int $legalEntityId,
        public readonly string $name,
        public readonly int $amount,
    ) {
    }

    /**
     * @return array{legal_entity_id: int, name: string, amount: int}
     */
    public function toArray(): array
    {
        return [
            'legal_entity_id' => $this->legalEntityId,
            'name' => $this->name,
            'amount' => $this->amount,
        ];
    }
}
