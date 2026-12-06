<?php

declare(strict_types=1);

namespace app\services;

use app\dto\DiscountResult;

/**
 * Правила скидок: максимум акций категорий, максимум с промокодом, плюс 5% зарегистрированному.
 */
final class DiscountResolver
{
    /**
     * Максимальный процент действующих акций товара с учётом скрытых категорий.
     *
     * Обход идёт вверх по дереву: скрытая категория обрывает наследование
     * и её собственная акция не применяется.
     *
     * @param int[] $categoryIds
     * @param array<int, array{id: int, parent_id: int|null, is_hidden: bool}> $categories
     * @param array<int, int> $promotionsByCategory
     */
    public function categoryPercent(array $categoryIds, array $categories, array $promotionsByCategory): int
    {
        $max = 0;

        foreach ($categoryIds as $categoryId) {
            $current = $categories[$categoryId] ?? null;
            while ($current !== null && !$current['is_hidden']) {
                $percent = $promotionsByCategory[$current['id']] ?? 0;
                $max = max($max, $percent);

                $parentId = $current['parent_id'];
                $current = $parentId === null ? null : ($categories[$parentId] ?? null);
            }
        }

        return $max;
    }

    /**
     * Итоговый процент строки: max(акция, промокод) + скидка зарегистрированного, не более 100%.
     *
     * @param int[] $categoryIds
     * @param array<int, array{id: int, parent_id: int|null, is_hidden: bool}> $categories
     * @param array<int, int> $promotionsByCategory
     */
    public function resolve(
        array $categoryIds,
        array $categories,
        array $promotionsByCategory,
        int $promoPercent,
        bool $registered,
        int $registeredPercent,
    ): DiscountResult {
        $categoryPercent = $this->categoryPercent($categoryIds, $categories, $promotionsByCategory);
        $base = max($categoryPercent, $promoPercent);
        $percent = min(100, $base + ($registered ? $registeredPercent : 0));

        $source = match (true) {
            $base === 0 => 'none',
            $promoPercent > $categoryPercent => 'promocode',
            default => 'category',
        };

        return new DiscountResult($percent, $source);
    }
}
