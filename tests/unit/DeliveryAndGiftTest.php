<?php

declare(strict_types=1);

namespace app\tests\unit;

use app\dto\GiftProduct;
use app\services\DeliveryCalculator;
use app\services\GiftResolver;
use Codeception\Test\Unit;

/**
 * Матрица 9, 11, 12: пороги от суммы до скидок, подарок, экспресс.
 */
final class DeliveryAndGiftTest extends Unit
{
    public function testFreeStandardFromRawSubtotalEvenAfterBigDiscount(): void
    {
        $delivery = (new DeliveryCalculator())->calculate('standard', 5000, 300, 600, 5000);

        $this->assertSame('standard', $delivery->method);
        $this->assertSame(0, $delivery->cost);
        $this->assertTrue($delivery->isFree);
    }

    public function testPaidStandardBelowThreshold(): void
    {
        $delivery = (new DeliveryCalculator())->calculate('standard', 4999, 300, 600, 5000);

        $this->assertSame(300, $delivery->cost);
        $this->assertFalse($delivery->isFree);
    }

    public function testExpressAlwaysPaid(): void
    {
        $delivery = (new DeliveryCalculator())->calculate('express', 100000, 300, 600, 5000);

        $this->assertSame('express', $delivery->method);
        $this->assertSame(600, $delivery->cost);
        $this->assertFalse($delivery->isFree);
    }

    public function testGiftExactlyAtThreshold(): void
    {
        $giftProduct = new GiftProduct(10, 'Шейкер 500 мл (подарок)');
        $resolver = new GiftResolver();

        $this->assertSame($giftProduct, $resolver->resolve(7000, 7000, $giftProduct));
        $this->assertNull($resolver->resolve(6999, 7000, $giftProduct));
        $this->assertNull($resolver->resolve(7000, 7000, null));
    }
}
