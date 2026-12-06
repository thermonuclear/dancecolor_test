<?php

declare(strict_types=1);

namespace app\services;

use RuntimeException;

/**
 * Ошибка расчёта, преобразуется контроллером в ответ 422.
 */
final class CartException extends RuntimeException
{
    /**
     * @param array<string, mixed> $details
     */
    public function __construct(
        string $message,
        public readonly string $errorCode = 'cart_error',
        public readonly array $details = [],
    ) {
        parent::__construct($message);
    }

    public static function unknownProduct(int $productId): self
    {
        return new self('Товар не найден', 'unknown_product', ['product_id' => $productId]);
    }

    public static function invalidPromocode(string $code): self
    {
        return new self('Промокод не найден или истёк', 'invalid_promocode', ['promocode' => $code]);
    }
}
