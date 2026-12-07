<?php

declare(strict_types=1);

namespace app\tests\api;

use app\tests\ApiTester;
use Codeception\Test\Unit;
use DateTimeImmutable;
use DateTimeZone;
use Yii;
use yii\console\Application;

/**
 * Матрица 15–18: сквозные сценарии API и ошибки.
 */
final class CartApiTest extends Unit
{
    protected ApiTester $tester;

    protected function _inject(ApiTester $tester): void
    {
        $this->tester = $tester;
    }

    protected function _before(): void
    {
        // API-тесты ходят по HTTP, поэтому приложение в процессе теста может быть не создано.
        if (Yii::$app === null) {
            new Application(require dirname(__DIR__, 2) . '/config/console.php');
        }

        // Даты в сиде заданы относительно дня миграции: на долгоживущем томе акции
        // и промокоды просрочатся. Нормализуем их к текущему дню теми же окнами, что в сиде.
        $now = new DateTimeImmutable('now', new DateTimeZone('Europe/Moscow'));
        $day = static fn (int $offset): string => $now->modify(($offset >= 0 ? '+' : '') . $offset . ' days')->format('Y-m-d');
        $db = Yii::$app->db;

        // Действующие: -30…+30; будущая акция: +10…+40; прошедшая: -40…-10.
        $db->createCommand()->update(
            'promotion',
            ['date_from' => $day(-30), 'date_to' => $day(30)],
            ['id' => [1, 2, 3, 4, 5, 6]],
        )->execute();
        $db->createCommand()->update(
            'promotion',
            ['date_from' => $day(10), 'date_to' => $day(40)],
            ['id' => 7],
        )->execute();
        $db->createCommand()->update(
            'promotion',
            ['date_from' => $day(-40), 'date_to' => $day(-10)],
            ['id' => 8],
        )->execute();
        $db->createCommand()->update(
            'promocode',
            ['date_from' => $day(-30), 'date_to' => $day(30)],
            ['id' => [1, 2]],
        )->execute();
        $db->createCommand()->update(
            'promocode',
            ['date_from' => $day(-40), 'date_to' => $day(-10)],
            ['id' => 3],
        )->execute();
    }

    public function testFullCalculationWithAllRules(): void
    {
        $this->tester->haveHttpHeader('Content-Type', 'application/json');
        $this->tester->sendPost('/api/cart/calculate', [
            'customer_id' => 1,
            'promocode' => 'BIG20',
            'delivery' => 'standard',
            'items' => [
                ['product_id' => 1, 'qty' => 4],
                ['product_id' => 8, 'qty' => 1],
            ],
        ]);

        $this->tester->seeResponseCodeIs(200);
        $this->tester->seeResponseIsJson();
        /** @var array<string, mixed> $response */
        $response = json_decode($this->tester->grabResponse(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame(11950, $response['subtotal']);
        $this->assertSame(35, $response['lines'][0]['discount_percent']);
        $this->assertSame(6474, $response['lines'][0]['line_total']);
        $this->assertSame(25, $response['lines'][1]['discount_percent']);
        $this->assertSame(1493, $response['lines'][1]['line_total']);
        $this->assertTrue($response['lines'][2]['is_gift']);
        $this->assertSame(0, $response['lines'][2]['line_total']);
        $this->assertSame(7967, $response['items_total']);
        $this->assertSame(0, $response['delivery']['cost']);
        $this->assertTrue($response['delivery']['is_free']);
        $this->assertSame(10, $response['gift']['product_id']);
        $this->assertTrue($response['promo']['applied']);
        $this->assertSame(7967, $response['total']);
        $this->assertSame([6474, 1493], array_column($response['payments'], 'amount'));
        $this->assertSame(
            $response['total'],
            array_sum(array_column($response['payments'], 'amount')),
        );
        $this->assertSame('RUB', $response['currency']);
    }

    public function testValidationErrors(): void
    {
        $validItem = ['product_id' => 1, 'qty' => 1];
        $cases = [
            ['delivery' => 'standard', 'items' => []],
            ['delivery' => 'standard', 'items' => [['product_id' => 999, 'qty' => 1]]],
            ['delivery' => 'standard', 'items' => [['product_id' => 1, 'qty' => 0]]],
            ['delivery' => 'standard', 'customer_id' => 999, 'items' => [$validItem]],
            ['delivery' => 'rocket', 'items' => [$validItem]],
            ['delivery' => 'standard', 'items' => [['product_id' => 10, 'qty' => 1]]],
            ['delivery' => 'standard', 'promocode' => 'NOSUCH', 'items' => [$validItem]],
        ];

        $this->tester->haveHttpHeader('Content-Type', 'application/json');
        foreach ($cases as $case) {
            $this->tester->sendPost('/api/cart/calculate', $case);
            $this->tester->seeResponseCodeIs(422);
            $this->tester->seeResponseIsJson();
            /** @var array<string, mixed> $response */
            $response = json_decode($this->tester->grabResponse(), true, 512, JSON_THROW_ON_ERROR);

            $this->assertArrayHasKey('error', $response);
            $this->assertArrayHasKey('code', $response['error']);
            $this->assertArrayHasKey('message', $response['error']);
            $this->assertArrayHasKey('details', $response['error']);
        }
    }

    /**
     * Сырые значения полей проверяются до попадания в DTO.
     */
    public function testRawInputTypesAreValidated(): void
    {
        $cases = [
            ['customer_id' => 1.5, 'field' => 'customer_id'],
            ['customer_id' => 2.7, 'field' => 'customer_id'],
            ['customer_id' => true, 'field' => 'customer_id'],
            ['customer_id' => 'abc', 'field' => 'customer_id'],
            ['promocode' => ['SAVE10'], 'field' => 'promocode'],
            ['delivery' => ['standard'], 'field' => 'delivery'],
        ];

        $this->tester->haveHttpHeader('Content-Type', 'application/json');
        foreach ($cases as $case) {
            $field = $case['field'];
            unset($case['field']);
            $this->tester->sendPost('/api/cart/calculate', $case + [
                'delivery' => 'standard',
                'items' => [['product_id' => 1, 'qty' => 1]],
            ]);

            $this->tester->seeResponseCodeIs(422);
            $this->tester->seeResponseIsJson();
            /** @var array<string, mixed> $response */
            $response = json_decode($this->tester->grabResponse(), true, 512, JSON_THROW_ON_ERROR);

            $this->assertSame('validation_failed', $response['error']['code']);
            $this->assertArrayHasKey($field, $response['error']['details']);
        }
    }

    /**
     * Пустые контейнеры и пустая строка отклоняются валидацией до попадания в DTO.
     */
    public function testEmptyContainersAreRejected(): void
    {
        $this->tester->haveHttpHeader('Content-Type', 'application/json');

        /** @var list<array{string, string}> $invalid */
        $invalid = [
            ['{"customer_id":[],"delivery":"standard","items":[{"product_id":1,"qty":1}]}', 'customer_id'],
            ['{"customer_id":{},"delivery":"standard","items":[{"product_id":1,"qty":1}]}', 'customer_id'],
            ['{"customer_id":"","delivery":"standard","items":[{"product_id":1,"qty":1}]}', 'customer_id'],
            ['{"promocode":[],"delivery":"standard","items":[{"product_id":1,"qty":1}]}', 'promocode'],
            ['{"promocode":{},"delivery":"standard","items":[{"product_id":1,"qty":1}]}', 'promocode'],
            ['{"delivery":[],"items":[{"product_id":1,"qty":1}]}', 'delivery'],
            ['{"delivery":{},"items":[{"product_id":1,"qty":1}]}', 'delivery'],
        ];

        foreach ($invalid as [$body, $field]) {
            $this->tester->sendPost('/api/cart/calculate', $body);

            $this->tester->seeResponseCodeIs(422);
            $this->tester->seeResponseIsJson();
            /** @var array<string, mixed> $response */
            $response = json_decode($this->tester->grabResponse(), true, 512, JSON_THROW_ON_ERROR);

            $this->assertSame('validation_failed', $response['error']['code']);
            $this->assertArrayHasKey($field, $response['error']['details']);
        }

        // null и числовая строка customer_id остаются допустимыми.
        /** @var list<array{string, int}> $valid */
        $valid = [
            ['{"customer_id":null,"delivery":"standard","items":[{"product_id":1,"qty":1}]}', 30],
            ['{"customer_id":"1","delivery":"standard","items":[{"product_id":1,"qty":1}]}', 35],
        ];

        foreach ($valid as [$body, $discount]) {
            $this->tester->sendPost('/api/cart/calculate', $body);

            $this->tester->seeResponseCodeIs(200);
            /** @var array<string, mixed> $response */
            $response = json_decode($this->tester->grabResponse(), true, 512, JSON_THROW_ON_ERROR);
            $this->assertSame($discount, $response['lines'][0]['discount_percent']);
        }
    }

    /**
     * Числовая строка customer_id остаётся допустимой.
     */
    public function testNumericStringCustomerIdIsAccepted(): void
    {
        $this->tester->haveHttpHeader('Content-Type', 'application/json');
        $this->tester->sendPost('/api/cart/calculate', [
            'customer_id' => '1',
            'delivery' => 'standard',
            'items' => [['product_id' => 1, 'qty' => 1]],
        ]);

        $this->tester->seeResponseCodeIs(200);
        /** @var array<string, mixed> $response */
        $response = json_decode($this->tester->grabResponse(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame(35, $response['lines'][0]['discount_percent']);
        $this->assertSame('category', $response['lines'][0]['discount_source']);

        // Гость получает только скидку категории.
        $this->tester->sendPost('/api/cart/calculate', [
            'delivery' => 'standard',
            'items' => [['product_id' => 1, 'qty' => 1]],
        ]);
        /** @var array<string, mixed> $guest */
        $guest = json_decode($this->tester->grabResponse(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame(30, $guest['lines'][0]['discount_percent']);
    }

    /**
     * Методы запросов ограничены verb-фильтром.
     */
    public function testHttpVerbEnforcement(): void
    {
        $this->tester->sendPost('/api/catalog');
        $this->tester->seeResponseCodeIs(405);
        $this->tester->seeResponseIsJson();
        $this->tester->seeResponseContainsJson([
            'error' => ['code' => 'method_not_allowed', 'message' => 'Метод не поддерживается'],
        ]);

        $this->tester->sendGet('/api/cart/calculate');
        $this->tester->seeResponseCodeIs(405);
        $this->tester->seeResponseIsJson();
        $this->tester->seeResponseContainsJson(['error' => ['code' => 'method_not_allowed']]);

        // Разрешённые методы продолжают работать.
        $this->tester->sendGet('/api/catalog');
        $this->tester->seeResponseCodeIs(200);

        $this->tester->haveHttpHeader('Content-Type', 'application/json');
        $this->tester->sendPost('/api/cart/calculate', [
            'delivery' => 'standard',
            'items' => [['product_id' => 1, 'qty' => 1]],
        ]);
        $this->tester->seeResponseCodeIs(200);
    }

    public function testQtyAtLimitIsAccepted(): void
    {
        $this->tester->haveHttpHeader('Content-Type', 'application/json');
        $this->tester->sendPost('/api/cart/calculate', [
            'delivery' => 'standard',
            'items' => [['product_id' => 1, 'qty' => 100]],
        ]);

        $this->tester->seeResponseCodeIs(200);
        $this->tester->seeResponseIsJson();
        /** @var array<string, mixed> $response */
        $response = json_decode($this->tester->grabResponse(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame(100, $response['lines'][0]['qty']);
    }

    public function testQtyAboveLimitIsRejected(): void
    {
        $this->tester->haveHttpHeader('Content-Type', 'application/json');
        $this->tester->sendPost('/api/cart/calculate', [
            'delivery' => 'standard',
            'items' => [['product_id' => 1, 'qty' => 101]],
        ]);

        $this->tester->seeResponseCodeIs(422);
        $this->tester->seeResponseIsJson();
    }

    public function testMergedDuplicateQtyAboveLimitIsRejected(): void
    {
        $this->tester->haveHttpHeader('Content-Type', 'application/json');
        $this->tester->sendPost('/api/cart/calculate', [
            'delivery' => 'standard',
            'items' => [
                ['product_id' => 1, 'qty' => 60],
                ['product_id' => 1, 'qty' => 60],
            ],
        ]);

        $this->tester->seeResponseCodeIs(422);
        $this->tester->seeResponseIsJson();
    }

    public function testDuplicateProductIdsAreMerged(): void
    {
        $this->tester->haveHttpHeader('Content-Type', 'application/json');
        $this->tester->sendPost('/api/cart/calculate', [
            'delivery' => 'standard',
            'items' => [
                ['product_id' => 1, 'qty' => 2],
                ['product_id' => 1, 'qty' => 3],
            ],
        ]);

        $this->tester->seeResponseCodeIs(200);
        /** @var array<string, mixed> $response */
        $response = json_decode($this->tester->grabResponse(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertCount(2, $response['lines']);
        $this->assertSame(1, $response['lines'][0]['product_id']);
        $this->assertSame(5, $response['lines'][0]['qty']);
        $this->assertSame(12450, $response['subtotal']);
    }

    public function testPromocodeBelowMinimumReportsShortfall(): void
    {
        $this->tester->haveHttpHeader('Content-Type', 'application/json');
        $this->tester->sendPost('/api/cart/calculate', [
            'promocode' => 'BIG20',
            'delivery' => 'standard',
            'items' => [['product_id' => 13, 'qty' => 10]],
        ]);

        $this->tester->seeResponseCodeIs(200);
        /** @var array<string, mixed> $response */
        $response = json_decode($this->tester->grabResponse(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertFalse($response['promo']['applied']);
        $this->assertSame('min_order_amount', $response['promo']['reason']);
        $this->assertSame(1510, $response['promo']['shortfall']);
    }

    public function testCatalog(): void
    {
        $this->tester->sendGet('/api/catalog');

        $this->tester->seeResponseCodeIs(200);
        $this->tester->seeResponseIsJson();
        /** @var array<string, mixed> $response */
        $response = json_decode($this->tester->grabResponse(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertCount(15, $response['products']);
        $this->assertSame(30, $response['products'][0]['promotion_percent']);
        $this->assertSame([3, 5], array_column($response['products'][0]['categories'], 'id'));
        $this->assertSame(15, $response['products'][6]['promotion_percent']);
        $this->assertSame(0, $response['products'][9]['promotion_percent']);
        $this->assertSame(0, $response['products'][11]['promotion_percent']);
        $this->assertCount(2, $response['customers']);
        $this->assertSame(300, $response['delivery']['standard']['cost']);
        $this->assertSame(5000, $response['delivery']['standard']['free_threshold']);
        $this->assertSame(600, $response['delivery']['express']['cost']);
        $this->assertSame(7000, $response['thresholds']['gift']);
        $this->assertSame(5, $response['registered_discount_percent']);
        $this->assertSame('RUB', $response['currency']);
    }

    public function testUnknownRouteReturnsJson404(): void
    {
        $this->tester->sendGet('/api/unknown');

        $this->tester->seeResponseCodeIs(404);
        $this->tester->seeResponseIsJson();
        $this->tester->seeResponseContainsJson(['error' => ['code' => 'not_found']]);
    }
}
