<?php

declare(strict_types=1);

use yii\db\Migration;

/**
 * Акции категорий: процент скидки на интервал дат, наследуется дочерними категориями.
 */
final class m261206_100005_create_promotion extends Migration
{
    public function safeUp(): bool
    {
        $this->createTable('promotion', [
            'id' => $this->primaryKey()->unsigned()->comment('Идентификатор'),
            'category_id' => $this->integer()->unsigned()->notNull()->comment('Категория'),
            'percent' => $this->smallInteger()->unsigned()->notNull()->comment('Процент скидки'),
            'date_from' => $this->date()->notNull()->comment('Дата начала включительно'),
            'date_to' => $this->date()->notNull()->comment('Дата окончания включительно'),
        ], "ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Акции категорий'");

        $this->createIndex('idx-promotion-category-dates', 'promotion', ['category_id', 'date_from', 'date_to']);
        $this->addForeignKey(
            'fk-promotion-category_id',
            'promotion',
            'category_id',
            'category',
            'id',
            'CASCADE',
            'CASCADE'
        );

        return true;
    }

    public function safeDown(): bool
    {
        $this->dropTable('promotion');

        return true;
    }
}
