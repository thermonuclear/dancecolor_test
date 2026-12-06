<?php

declare(strict_types=1);

namespace app\models;

use DateTimeImmutable;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * Акция категории: процент скидки на интервал дат (включительно).
 *
 * @property int $id
 * @property int $category_id
 * @property int $percent
 * @property string $date_from
 * @property string $date_to
 * @property-read Category $category
 */
final class Promotion extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'promotion';
    }

    /**
     * @return list<array<mixed>>
     */
    public function rules(): array
    {
        return [
            [['category_id', 'percent', 'date_from', 'date_to'], 'required'],
            [['category_id', 'percent'], 'integer', 'min' => 0],
            [['percent'], 'integer', 'max' => 100],
            [['date_from', 'date_to'], 'date', 'format' => 'php:Y-m-d'],
        ];
    }

    /**
     * Категория акции.
     */
    public function getCategory(): ActiveQuery
    {
        return $this->hasOne(Category::class, ['id' => 'category_id']);
    }

    /**
     * Действует ли акция на дату $now (границы включительно).
     */
    public function isActiveAt(DateTimeImmutable $now): bool
    {
        $day = $now->format('Y-m-d');

        return $day >= $this->date_from && $day <= $this->date_to;
    }

    /**
     * Акции, действующие на дату $now (границы включительно).
     */
    public static function findActiveAt(DateTimeImmutable $now): ActiveQuery
    {
        $day = $now->format('Y-m-d');

        return self::find()
            ->andWhere(['<=', 'date_from', $day])
            ->andWhere(['>=', 'date_to', $day]);
    }
}
