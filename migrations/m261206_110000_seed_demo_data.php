<?php

declare(strict_types=1);

use yii\db\Migration;

/**
 * Демо-данные: все кейсы расчёта (акции, наследование, скрытие, промокоды, подарок).
 */
final class m261206_110000_seed_demo_data extends Migration
{
    public function safeUp(): bool
    {
        // Даты относительно текущего дня (МСК), чтобы демо работало в любой день.
        $now = new DateTimeImmutable('now', new DateTimeZone('Europe/Moscow'));
        $day = static fn (int $offset): string => $now->modify(($offset >= 0 ? '+' : '') . $offset . ' days')->format('Y-m-d');

        $this->batchInsert('legal_entity', ['id', 'name'], [
            [1, 'СпортПит'],
            [2, 'Мерч'],
        ]);

        $this->batchInsert('category', ['id', 'parent_id', 'name', 'is_hidden', 'sort'], [
            [1, null, 'Питание', 0, 10],
            [2, null, 'Мерч', 0, 20],
            [3, 1, 'Протеин', 0, 10],
            [4, 1, 'Креатин', 0, 20],
            [5, 1, 'Витамины', 0, 30],
            [6, 2, 'Футболки', 0, 10],
            [7, 2, 'Шейкеры', 0, 20],
            // Скрытая категория с действующей акцией: её скидка не применяется.
            [8, 1, 'Скрытая акция', 1, 40],
            // Видимый ребёнок скрытой категории со своей акцией 15%.
            [9, 8, 'Суперфуд', 0, 10],
        ]);

        $this->batchInsert('promotion', ['id', 'category_id', 'percent', 'date_from', 'date_to'], [
            [1, 3, 20, $day(-30), $day(30)],
            [2, 4, 10, $day(-30), $day(30)],
            [3, 5, 30, $day(-30), $day(30)],
            [4, 8, 25, $day(-30), $day(30)],   // скрытая — не действует и не наследуется
            [5, 9, 15, $day(-30), $day(30)],   // своя акция видимого ребёнка
            [6, 6, 10, $day(-30), $day(30)],
            [7, 7, 50, $day(10), $day(40)],    // будущая акция — ещё не действует
            [8, 2, 40, $day(-40), $day(-10)],  // прошлая акция корня — не наследуется
        ]);

        $this->batchInsert('promocode', ['id', 'code', 'percent', 'date_from', 'date_to', 'min_order_amount'], [
            [1, 'SAVE10', 10, $day(-30), $day(30), null],
            [2, 'BIG20', 20, $day(-30), $day(30), 3000],
            [3, 'OLD15', 15, $day(-40), $day(-10), null],
        ]);

        $this->batchInsert('product', ['id', 'name', 'price', 'legal_entity_id', 'is_gift', 'sku'], [
            [1, 'Протеин сывороточный 1 кг', 2490, 1, 0, 'SP-WHEY-1KG'],
            [2, 'Протеин казеиновый 900 г', 2790, 1, 0, 'SP-CASEIN-900'],
            [3, 'Креатин моногидрат 300 г', 1290, 1, 0, 'SP-CREATINE-300'],
            [4, 'Витамины D3 60 капсул', 990, 1, 0, 'SP-D3-60'],
            [5, 'BCAA 10 г', 1890, 1, 0, 'SP-BCAA-10'],
            [6, 'Омега-3 100 капсул', 1190, 1, 0, 'SP-OMEGA-100'],
            [7, 'Суперфуд матча 100 г', 1590, 1, 0, 'SP-MATCHA-100'],
            [8, 'Футболка «Данс»', 1990, 2, 0, 'MR-TSHIRT-DANCE'],
            [9, 'Футболка «Колор»', 2190, 2, 0, 'MR-TSHIRT-COLOR'],
            [10, 'Шейкер 500 мл (подарок)', 690, 2, 1, 'MR-SHAKER-GIFT'],
            [11, 'Шейкер 700 мл', 790, 2, 0, 'MR-SHAKER-700'],
            [12, 'Термокружка 450 мл', 990, 2, 0, 'MR-TERMOCUP-450'],
            [13, 'Энергетик 250 мл', 149, 1, 0, 'SP-ENERGY-250'],
            [14, 'Аминокислоты EAA 300 г', 2390, 1, 0, 'SP-EAA-300'],
            [15, 'Полотенце Sport', 890, 2, 0, 'MR-TOWEL-SPORT'],
        ]);

        $this->batchInsert('product_category', ['product_id', 'category_id'], [
            // Товар в двух категориях с разными акциями (20% и 30%) — проверка max.
            [1, 3],
            [1, 5],
            [2, 3],
            [3, 4],
            [4, 5],
            [5, 3],
            [6, 5],
            // Ребёнок скрытой категории: 25% родителя игнорируется, действует 15%.
            [7, 9],
            [8, 6],
            [9, 6],
            // Акция шейкеров в будущем — сегодня скидки нет.
            [10, 7],
            [11, 7],
            // Категория корня Мерч с прошедшей акцией — сегодня скидки нет.
            [12, 2],
            [13, 1],
            [14, 4],
            [15, 6],
        ]);

        $this->batchInsert('customer', ['id', 'name', 'is_registered'], [
            [1, 'Анна (зарегистрированный)', 1],
            [2, 'Гость', 0],
        ]);

        $this->batchInsert('setting', ['key', 'value'], [
            ['delivery_standard_cost', '300'],
            ['delivery_express_cost', '600'],
            ['free_delivery_threshold', '5000'],
            ['gift_threshold', '7000'],
            ['gift_product_id', '10'],
            ['registered_discount_percent', '5'],
        ]);

        return true;
    }

    public function safeDown(): bool
    {
        $this->delete('product_category');
        $this->delete('promotion');
        $this->delete('promocode');
        $this->delete('product');
        $this->delete('category');
        $this->delete('legal_entity');
        $this->delete('customer');
        $this->delete('setting');

        return true;
    }
}
