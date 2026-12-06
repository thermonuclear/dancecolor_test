<?php

declare(strict_types=1);

namespace app\repositories;

use app\models\Promotion;
use DateTimeImmutable;

/**
 * Запросы акций категорий: только действующие на момент расчёта.
 */
final class PromotionRepository implements PromotionRepositoryInterface
{
    /**
     * Максимальный действующий процент по каждой категории.
     * Категории без акции в результат не попадают.
     *
     * @return array<int, int>
     */
    public function findActivePercentByCategory(DateTimeImmutable $now): array
    {
        /** @var Promotion[] $promotions */
        $promotions = Promotion::findActiveAt($now)->all();

        $result = [];
        foreach ($promotions as $promotion) {
            $categoryId = (int) $promotion->category_id;
            $percent = (int) $promotion->percent;
            if (!array_key_exists($categoryId, $result) || $percent > $result[$categoryId]) {
                $result[$categoryId] = $percent;
            }
        }

        return $result;
    }
}
