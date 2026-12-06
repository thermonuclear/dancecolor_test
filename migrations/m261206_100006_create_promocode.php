<?php

declare(strict_types=1);

use yii\db\Migration;

/**
 * Промокоды: один код на заказ, срок действия и необязательная минимальная сумма.
 */
final class m261206_100006_create_promocode extends Migration
{
    public function safeUp(): bool
    {
        $this->createTable('promocode', [
            'id' => $this->primaryKey()->unsigned()->comment('Идентификатор'),
            'code' => $this->string(32)->notNull()->comment('Код промокода'),
            'percent' => $this->smallInteger()->unsigned()->notNull()->comment('Процент скидки'),
            'date_from' => $this->date()->notNull()->comment('Дата начала включительно'),
            'date_to' => $this->date()->notNull()->comment('Дата окончания включительно'),
            'min_order_amount' => $this->integer()->unsigned()->null()->defaultValue(null)->comment('Минимальная сумма заказа до скидок'),
        ], "ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Промокоды'");

        $this->createIndex('idx-promocode-code', 'promocode', 'code', true);
        $this->createIndex('idx-promocode-dates', 'promocode', ['date_from', 'date_to']);

        return true;
    }

    public function safeDown(): bool
    {
        $this->dropTable('promocode');

        return true;
    }
}
