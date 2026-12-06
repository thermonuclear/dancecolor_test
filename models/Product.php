<?php

declare(strict_types=1);

namespace app\models;

use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * Товар каталога: цена в рублях, принадлежность юрлицу, признак подарка.
 *
 * @property int $id
 * @property string $name
 * @property int $price
 * @property int $legal_entity_id
 * @property bool $is_gift
 * @property string $sku
 * @property-read Category[] $categories
 * @property-read LegalEntity $legalEntity
 */
final class Product extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'product';
    }

    /**
     * @return list<array<mixed>>
     */
    public function rules(): array
    {
        return [
            [['name', 'price', 'legal_entity_id', 'sku'], 'required'],
            [['name'], 'string', 'max' => 255],
            [['sku'], 'string', 'max' => 64],
            [['price', 'legal_entity_id'], 'integer', 'min' => 0],
            [['is_gift'], 'boolean'],
        ];
    }

    /**
     * Категории товара через таблицу связи.
     */
    public function getCategories(): ActiveQuery
    {
        return $this->hasMany(Category::class, ['id' => 'category_id'])
            ->viaTable(ProductCategory::tableName(), ['product_id' => 'id'])
            ->orderBy(['sort' => SORT_ASC, 'id' => SORT_ASC]);
    }

    /**
     * Юрлицо-продавец.
     */
    public function getLegalEntity(): ActiveQuery
    {
        return $this->hasOne(LegalEntity::class, ['id' => 'legal_entity_id']);
    }

    /**
     * Только покупаемые товары (не подарки).
     */
    public static function findPurchasable(): ActiveQuery
    {
        return self::find()->andWhere(['is_gift' => false]);
    }
}
