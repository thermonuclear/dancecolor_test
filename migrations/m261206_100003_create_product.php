<?php

declare(strict_types=1);

use yii\db\Migration;

/**
 * Товары: цена в целых рублях, признак подарка и принадлежность юрлицу.
 */
final class m261206_100003_create_product extends Migration
{
    public function safeUp(): bool
    {
        $this->createTable('product', [
            'id' => $this->primaryKey()->unsigned()->comment('Идентификатор'),
            'name' => $this->string(255)->notNull()->comment('Название товара'),
            'price' => $this->integer()->unsigned()->notNull()->comment('Цена в рублях'),
            'legal_entity_id' => $this->integer()->unsigned()->notNull()->comment('Юрлицо-продавец'),
            'is_gift' => $this->boolean()->notNull()->defaultValue(false)->comment('Товар-подарок'),
            'sku' => $this->string(64)->notNull()->comment('Артикул'),
        ], "ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Товары'");

        $this->createIndex('idx-product-legal_entity_id', 'product', 'legal_entity_id');
        $this->createIndex('idx-product-sku', 'product', 'sku', true);
        $this->addForeignKey(
            'fk-product-legal_entity_id',
            'product',
            'legal_entity_id',
            'legal_entity',
            'id',
            'RESTRICT',
            'CASCADE'
        );

        return true;
    }

    public function safeDown(): bool
    {
        $this->dropTable('product');

        return true;
    }
}
