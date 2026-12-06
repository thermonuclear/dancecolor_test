<?php

declare(strict_types=1);

namespace app\models;

use yii\db\ActiveRecord;

/**
 * Покупатель: зарегистрированный получает постоянные 5% сверх акции.
 *
 * @property int $id
 * @property string $name
 * @property bool $is_registered
 */
final class Customer extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'customer';
    }

    /**
     * @return list<array<mixed>>
     */
    public function rules(): array
    {
        return [
            [['name'], 'required'],
            [['name'], 'string', 'max' => 255],
            [['is_registered'], 'boolean'],
        ];
    }
}
