<?php

declare(strict_types=1);

use yii\db\Migration;

/**
 * Покупатели: зарегистрированный получает постоянные 5% сверх акции.
 */
final class m261206_100007_create_customer extends Migration
{
    public function safeUp(): bool
    {
        $this->createTable('customer', [
            'id' => $this->primaryKey()->unsigned()->comment('Идентификатор'),
            'name' => $this->string(255)->notNull()->comment('Имя покупателя'),
            'is_registered' => $this->boolean()->notNull()->defaultValue(false)->comment('Зарегистрирован'),
        ], "ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Покупатели'");

        return true;
    }

    public function safeDown(): bool
    {
        $this->dropTable('customer');

        return true;
    }
}
