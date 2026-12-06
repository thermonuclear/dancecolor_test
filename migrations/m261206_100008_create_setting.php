<?php

declare(strict_types=1);

use yii\db\Migration;

/**
 * Настройки расчёта: пороги, стоимость доставки и скидка зарегистрированного.
 */
final class m261206_100008_create_setting extends Migration
{
    public function safeUp(): bool
    {
        $this->createTable('setting', [
            'key' => $this->string(64)->notNull()->comment('Ключ настройки'),
            'value' => $this->string(255)->notNull()->comment('Значение настройки'),
        ], "ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Настройки магазина'");

        $this->addPrimaryKey('pk-setting', 'setting', 'key');

        return true;
    }

    public function safeDown(): bool
    {
        $this->dropTable('setting');

        return true;
    }
}
