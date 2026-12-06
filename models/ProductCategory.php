<?php

declare(strict_types=1);

namespace app\models;

use yii\db\ActiveRecord;

/**
 * Связь «товар — категория» (составной первичный ключ).
 *
 * @property int $product_id
 * @property int $category_id
 */
final class ProductCategory extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'product_category';
    }

    /**
     * @return list<array<mixed>>
     */
    public function rules(): array
    {
        return [
            [['product_id', 'category_id'], 'required'],
            [['product_id', 'category_id'], 'integer', 'min' => 1],
            [['product_id', 'category_id'], 'unique', 'targetAttribute' => ['product_id', 'category_id']],
        ];
    }
}
