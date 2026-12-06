<?php

declare(strict_types=1);

namespace app\models;

use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * Юридическое лицо-продавец: на заказ всегда два платежа.
 *
 * @property int $id
 * @property string $name
 * @property-read Product[] $products
 */
final class LegalEntity extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'legal_entity';
    }

    /**
     * @return list<array<mixed>>
     */
    public function rules(): array
    {
        return [
            [['name'], 'required'],
            [['name'], 'string', 'max' => 255],
        ];
    }

    /**
     * Товары юрлица.
     */
    public function getProducts(): ActiveQuery
    {
        return $this->hasMany(Product::class, ['legal_entity_id' => 'id']);
    }
}
