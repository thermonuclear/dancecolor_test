<?php

declare(strict_types=1);

namespace app\models;

use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * Категория товара: дерево с признаком скрытия акции.
 *
 * @property int $id
 * @property int|null $parent_id
 * @property string $name
 * @property bool $is_hidden
 * @property int $sort
 * @property-read Category|null $parent
 * @property-read Category[] $children
 * @property-read Product[] $products
 * @property-read Promotion[] $promotions
 */
final class Category extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'category';
    }

    /**
     * @return list<array<mixed>>
     */
    public function rules(): array
    {
        return [
            [['name'], 'required'],
            [['name'], 'string', 'max' => 255],
            [['parent_id', 'sort'], 'integer'],
            [['is_hidden'], 'boolean'],
        ];
    }

    /**
     * Родительская категория.
     */
    public function getParent(): ActiveQuery
    {
        return $this->hasOne(self::class, ['id' => 'parent_id']);
    }

    /**
     * Дочерние категории.
     */
    public function getChildren(): ActiveQuery
    {
        return $this->hasMany(self::class, ['parent_id' => 'id']);
    }

    /**
     * Товары категории.
     */
    public function getProducts(): ActiveQuery
    {
        return $this->hasMany(Product::class, ['id' => 'product_id'])
            ->viaTable(ProductCategory::tableName(), ['category_id' => 'category_id']);
    }

    /**
     * Акции категории.
     */
    public function getPromotions(): ActiveQuery
    {
        return $this->hasMany(Promotion::class, ['category_id' => 'id']);
    }

    /**
     * Только видимые категории.
     */
    public static function findVisible(): ActiveQuery
    {
        return self::find()->andWhere(['is_hidden' => false]);
    }
}
