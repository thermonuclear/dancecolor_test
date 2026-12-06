<?php

declare(strict_types=1);

namespace app\tests\unit;

use app\models\Promotion;
use app\services\DiscountResolver;
use Codeception\Test\Unit;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Матрица 1–7: правила скидок и даты акций.
 */
final class DiscountResolverTest extends Unit
{
    /**
     * @return array<int, array{id: int, parent_id: int|null, is_hidden: bool}>
     */
    private function categories(): array
    {
        return [
            1 => ['id' => 1, 'parent_id' => null, 'is_hidden' => false],
            2 => ['id' => 2, 'parent_id' => 1, 'is_hidden' => false],
            3 => ['id' => 3, 'parent_id' => 2, 'is_hidden' => false],
            4 => ['id' => 4, 'parent_id' => 1, 'is_hidden' => true],
            5 => ['id' => 5, 'parent_id' => 4, 'is_hidden' => false],
        ];
    }

    public function testAdditiveRegisteredDiscountOnTopOfCategory(): void
    {
        $resolver = new DiscountResolver();
        $result = $resolver->resolve(
            [2],
            $this->categories(),
            [2 => 20],
            0,
            true,
            5,
        );

        $this->assertSame(25, $result->percent);
        $this->assertSame('category', $result->source);
    }

    public function testPromocodeWinsOverCategoryAndAddsRegistered(): void
    {
        $resolver = new DiscountResolver();
        $result = $resolver->resolve(
            [2],
            $this->categories(),
            [2 => 10],
            20,
            true,
            5,
        );

        $this->assertSame(25, $result->percent);
        $this->assertSame('promocode', $result->source);
    }

    public function testMaxOfTwoCategories(): void
    {
        $resolver = new DiscountResolver();

        $this->assertSame(
            30,
            $resolver->categoryPercent([2, 3], $this->categories(), [2 => 10, 3 => 30]),
        );
    }

    public function testParentPromotionInheritedByVisibleChild(): void
    {
        $resolver = new DiscountResolver();

        $this->assertSame(
            20,
            $resolver->categoryPercent([3], $this->categories(), [2 => 20]),
        );
    }

    public function testHiddenParentPromotionNotInheritedButChildOwnWorks(): void
    {
        $resolver = new DiscountResolver();

        $this->assertSame(
            15,
            $resolver->categoryPercent([5], $this->categories(), [4 => 25, 5 => 15]),
        );
    }

    public function testHiddenCategoryOwnPromotionDoesNotApply(): void
    {
        $resolver = new DiscountResolver();

        $this->assertSame(
            0,
            $resolver->categoryPercent([4], $this->categories(), [4 => 25]),
        );
    }

    public function testPromotionDatesInclusiveAndOutOfRange(): void
    {
        $timezone = new DateTimeZone('Europe/Moscow');
        $promotion = new Promotion([
            'date_from' => '2026-01-01',
            'date_to' => '2026-12-31',
        ]);

        $this->assertTrue($promotion->isActiveAt(new DateTimeImmutable('2026-01-01 00:00:00', $timezone)));
        $this->assertTrue($promotion->isActiveAt(new DateTimeImmutable('2026-12-31 23:59:59', $timezone)));
        $this->assertFalse($promotion->isActiveAt(new DateTimeImmutable('2025-12-31 23:59:59', $timezone)));
        $this->assertFalse($promotion->isActiveAt(new DateTimeImmutable('2027-01-01 00:00:00', $timezone)));

        $resolver = new DiscountResolver();
        $this->assertSame(0, $resolver->categoryPercent([2], $this->categories(), []));
    }
}
