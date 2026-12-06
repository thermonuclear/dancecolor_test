<?php

declare(strict_types=1);

use yii\db\Migration;

/**
 * Юридические лица: товар принадлежит одному из них, оплата делится на два платежа.
 */
final class m261206_100001_create_legal_entity extends Migration
{
    public function safeUp(): bool
    {
        $this->createTable('legal_entity', [
            'id' => $this->primaryKey()->unsigned()->comment('Идентификатор'),
            'name' => $this->string(255)->notNull()->comment('Название юрлица'),
        ], "ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Юридические лица'");

        return true;
    }

    public function safeDown(): bool
    {
        $this->dropTable('legal_entity');

        return true;
    }
}
