<?php

declare(strict_types=1);

namespace app\models;

use yii\db\ActiveRecord;

/**
 * Настройка расчёта: ключ — целое число в виде строки (пороги, тарифы, проценты).
 *
 * @property string $key
 * @property string $value
 */
final class Setting extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'setting';
    }

    /**
     * @return list<array<mixed>>
     */
    public function rules(): array
    {
        return [
            [['key', 'value'], 'required'],
            [['key'], 'string', 'max' => 64],
            [['value'], 'string', 'max' => 255],
            [['key'], 'unique'],
        ];
    }
}
