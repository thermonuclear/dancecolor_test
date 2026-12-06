<?php

declare(strict_types=1);

namespace app\services;

use app\dto\Payment;

/**
 * Разделение оплаты между юрлицами: сумма товаров + пропорциональная доля доставки.
 * Остаток раздаётся по наибольшим дробным частям, сумма платежей всегда равна итогу.
 */
final class PaymentSplitter
{
    /**
     * @param array<int, int> $itemsByEntity юрлицо => сумма товаров без подарка
     * @param array<int, string> $entityNames юрлицо => название
     * @return Payment[]
     */
    public function split(array $itemsByEntity, array $entityNames, int $deliveryCost, int $itemsTotal): array
    {
        ksort($entityNames);
        $entityIds = array_map('intval', array_keys($entityNames));

        if ($entityIds === []) {
            return [];
        }

        $total = $itemsTotal + $deliveryCost;

        // Нет товаров в корзине — всю сумму (доставку) относим на первое юрлицо.
        if ($itemsTotal <= 0) {
            $amounts = array_fill_keys($entityIds, 0);
            $amounts[$entityIds[0]] = $total;

            return $this->buildPayments($entityNames, $entityIds, $amounts);
        }

        /** @var array<int, int> $floors */
        $floors = [];
        /** @var array<int, int> $remainders */
        $remainders = [];
        foreach ($entityIds as $entityId) {
            $numerator = ($itemsByEntity[$entityId] ?? 0) * $total;
            $floors[$entityId] = intdiv($numerator, $itemsTotal);
            $remainders[$entityId] = $numerator % $itemsTotal;
        }

        $left = $total - array_sum($floors);
        foreach ($this->sortedByRemainder($entityIds, $remainders, $itemsByEntity) as $entityId) {
            if ($left <= 0) {
                break;
            }
            $floors[$entityId]++;
            $left--;
        }

        return $this->buildPayments($entityNames, $entityIds, $floors);
    }

    /**
     * Порядок раздачи остатка: большая дробная часть, затем большая сумма товаров, затем id.
     *
     * @param int[] $entityIds
     * @param array<int, int> $remainders
     * @param array<int, int> $itemsByEntity
     * @return int[]
     */
    private function sortedByRemainder(array $entityIds, array $remainders, array $itemsByEntity): array
    {
        usort(
            $entityIds,
            static function (int $left, int $right) use ($remainders, $itemsByEntity): int {
                return [$remainders[$right], $itemsByEntity[$right] ?? 0, -$right]
                    <=> [$remainders[$left], $itemsByEntity[$left] ?? 0, -$left];
            },
        );

        return $entityIds;
    }

    /**
     * @param array<int, string> $entityNames
     * @param int[] $entityIds
     * @param array<int, int> $amounts
     * @return Payment[]
     */
    private function buildPayments(array $entityNames, array $entityIds, array $amounts): array
    {
        $payments = [];
        foreach ($entityIds as $entityId) {
            $payments[] = new Payment($entityId, $entityNames[$entityId], $amounts[$entityId] ?? 0);
        }

        return $payments;
    }
}
