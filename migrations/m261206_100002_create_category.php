<?php

declare(strict_types=1);

use yii\db\Migration;

/**
 * Категории: дерево с возможностью скрыть акцию категории.
 */
final class m261206_100002_create_category extends Migration
{
    public function safeUp(): bool
    {
        $this->createTable('category', [
            'id' => $this->primaryKey()->unsigned()->comment('Идентификатор'),
            'parent_id' => $this->integer()->unsigned()->null()->defaultValue(null)->comment('Родительская категория'),
            'name' => $this->string(255)->notNull()->comment('Название категории'),
            'is_hidden' => $this->boolean()->notNull()->defaultValue(false)->comment('Категория скрыта: акция не действует'),
            'sort' => $this->integer()->notNull()->defaultValue(0)->comment('Порядок вывода'),
        ], "ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Категории товаров'");

        $this->createIndex('idx-category-parent_id', 'category', 'parent_id');
        $this->addForeignKey(
            'fk-category-parent_id',
            'category',
            'parent_id',
            'category',
            'id',
            'SET NULL',
            'CASCADE'
        );

        return true;
    }

    public function safeDown(): bool
    {
        $this->dropTable('category');

        return true;
    }
}
