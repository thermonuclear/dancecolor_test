<?php

declare(strict_types=1);

use yii\db\Migration;

/**
 * Связь товара и категорий: один товар может лежать в нескольких категориях.
 */
final class m261206_100004_create_product_category extends Migration
{
    public function safeUp(): bool
    {
        $this->createTable('product_category', [
            'product_id' => $this->integer()->unsigned()->notNull()->comment('Товар'),
            'category_id' => $this->integer()->unsigned()->notNull()->comment('Категория'),
        ], "ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Категории товара'");

        $this->addPrimaryKey('pk-product_category', 'product_category', ['product_id', 'category_id']);
        $this->createIndex('idx-product_category-category_id', 'product_category', 'category_id');
        $this->addForeignKey(
            'fk-product_category-product_id',
            'product_category',
            'product_id',
            'product',
            'id',
            'CASCADE',
            'CASCADE'
        );
        $this->addForeignKey(
            'fk-product_category-category_id',
            'product_category',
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
        $this->dropTable('product_category');

        return true;
    }
}
