<?php

declare(strict_types=1);

namespace app\tests\unit;

use app\services\PaymentSplitter;
use Codeception\Test\Unit;

/**
 * Матрица 13: два платежа, пропорциональная доставка, инвариант суммы.
 */
final class PaymentSplitterTest extends Unit
{
    public function testFractionalDeliveryDistributedByLargestRemainder(): void
    {
        $payments = (new PaymentSplitter())->split(
            [1 => 1000, 2 => 2000],
            [1 => 'СпортПит', 2 => 'Мерч'],
            100,
            3000,
        );

        $this->assertSame([1033, 2067], array_map(static fn ($payment): int => $payment->amount, $payments));
        $this->assertSame(3100, array_sum(array_map(static fn ($payment): int => $payment->amount, $payments)));
    }

    public function testExactSplitWithoutRemainder(): void
    {
        $payments = (new PaymentSplitter())->split(
            [1 => 3334, 2 => 1666],
            [1 => 'СпортПит', 2 => 'Мерч'],
            300,
            5000,
        );

        $this->assertSame([3534, 1766], array_map(static fn ($payment): int => $payment->amount, $payments));
        $this->assertSame(5300, array_sum(array_map(static fn ($payment): int => $payment->amount, $payments)));
    }

    public function testOneLegalEntityGetsWholeTotal(): void
    {
        $payments = (new PaymentSplitter())->split(
            [1 => 2000],
            [1 => 'СпортПит', 2 => 'Мерч'],
            300,
            2000,
        );

        $this->assertSame([2300, 0], array_map(static fn ($payment): int => $payment->amount, $payments));
        $this->assertSame(2300, array_sum(array_map(static fn ($payment): int => $payment->amount, $payments)));
    }

    public function testManyEntitiesRemainderNeverBreaksInvariant(): void
    {
        $payments = (new PaymentSplitter())->split(
            [1 => 1000, 2 => 1000, 3 => 1000],
            [1 => 'А', 2 => 'Б', 3 => 'В'],
            100,
            3000,
        );

        $this->assertSame([1034, 1033, 1033], array_map(static fn ($payment): int => $payment->amount, $payments));
        $this->assertSame(3100, array_sum(array_map(static fn ($payment): int => $payment->amount, $payments)));
    }

    public function testEmptyItemsKeepsInvariant(): void
    {
        $payments = (new PaymentSplitter())->split([], [1 => 'А', 2 => 'Б'], 300, 0);

        $this->assertSame([300, 0], array_map(static fn ($payment): int => $payment->amount, $payments));
        $this->assertSame(300, array_sum(array_map(static fn ($payment): int => $payment->amount, $payments)));
    }
}
