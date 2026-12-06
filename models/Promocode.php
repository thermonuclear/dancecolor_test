<?php

declare(strict_types=1);

namespace app\models;

use DateTimeImmutable;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * Промокод: процент скидки, срок действия и необязательная минимальная сумма.
 *
 * @property int $id
 * @property string $code
 * @property int $percent
 * @property string $date_from
 * @property string $date_to
 * @property int|null $min_order_amount
 */
final class Promocode extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'promocode';
    }

    /**
     * @return list<array<mixed>>
     */
    public function rules(): array
    {
        return [
            [['code', 'percent', 'date_from', 'date_to'], 'required'],
            [['code'], 'string', 'max' => 32],
            [['percent'], 'integer', 'min' => 0, 'max' => 100],
            [['date_from', 'date_to'], 'date', 'format' => 'php:Y-m-d'],
            [['min_order_amount'], 'integer', 'min' => 0],
        ];
    }

    /**
     * Действует ли промокод на дату $now (границы включительно).
     */
    public function isActiveAt(DateTimeImmutable $now): bool
    {
        $day = $now->format('Y-m-d');

        return $day >= $this->date_from && $day <= $this->date_to;
    }

    /**
     * Промокоды, действующие на дату $now.
     */
    public static function findActiveAt(DateTimeImmutable $now): ActiveQuery
    {
        $day = $now->format('Y-m-d');

        return self::find()
            ->andWhere(['<=', 'date_from', $day])
            ->andWhere(['>=', 'date_to', $day]);
    }
}
