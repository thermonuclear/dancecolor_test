<?php

declare(strict_types=1);

namespace app\repositories;

use app\models\Promocode;

/**
 * Запросы промокодов.
 */
final class PromocodeRepository implements PromocodeRepositoryInterface
{
    /**
     * Промокод по коду (точное совпадение).
     */
    public function findByCode(string $code): ?Promocode
    {
        /** @var Promocode|null $promocode */
        $promocode = Promocode::find()->andWhere(['code' => $code])->one();

        return $promocode;
    }
}
