<?php

declare(strict_types=1);

namespace app\dto;

/**
 * Полный результат расчёта корзины.
 */
final class CartResult
{
    /**
     * @param CartLineResult[] $lines
     * @param Payment[] $payments
     * @param array{method: string, cost: int, is_free: bool} $delivery
     * @param array{product_id: int, name: string}|null $gift
     * @param array{applied: bool, percent: int, reason?: string, shortfall?: int} $promo
     */
    public function __construct(
        public readonly array $lines,
        public readonly int $subtotal,
        public readonly int $discountTotal,
        public readonly int $itemsTotal,
        public readonly array $delivery,
        public readonly ?array $gift,
        public readonly array $promo,
        public readonly int $total,
        public readonly array $payments,
    ) {
    }

    /**
     * Представление результата в API-ответе (контракт зафиксирован).
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'lines' => array_map(static fn (CartLineResult $line): array => $line->toArray(), $this->lines),
            'subtotal' => $this->subtotal,
            'discount_total' => $this->discountTotal,
            'items_total' => $this->itemsTotal,
            'delivery' => $this->delivery,
            'gift' => $this->gift,
            'promo' => $this->promo,
            'total' => $this->total,
            'payments' => array_map(static fn (Payment $payment): array => $payment->toArray(), $this->payments),
            'currency' => 'RUB',
        ];
    }
}
