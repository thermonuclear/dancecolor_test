<?php

declare(strict_types=1);

namespace app\tests\unit;

use app\dto\CartInput;
use app\models\Category;
use app\models\Customer;
use app\models\LegalEntity;
use app\models\Product;
use app\models\Promocode;
use app\repositories\CatalogRepositoryInterface;
use app\repositories\CustomerRepositoryInterface;
use app\repositories\PromocodeRepositoryInterface;
use app\repositories\PromotionRepositoryInterface;
use app\repositories\SettingsRepositoryInterface;
use app\services\CartCalculator;
use app\services\CartException;
use app\services\Clock;
use app\services\DeliveryCalculator;
use app\services\DiscountResolver;
use app\services\GiftResolver;
use app\services\PaymentSplitter;
use Codeception\Test\Unit;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Матрица 1, 2, 8, 9, 10, 11, 13, 14: расчёт целиком на фиктивных репозиториях.
 */
final class CartCalculatorTest extends Unit
{
    private const NOW = '2026-06-15 12:00:00';

    public function testRegisteredDiscountIsAdditiveAndPaymentsSplit(): void
    {
        $calculator = $this->calculator(
            [$this->product(1, 1000, 1, [2])],
            [2 => 20],
            null,
            [1 => $this->customer(1, true)],
        );

        $result = $calculator->calculate(new CartInput(1, null, 'standard', [1 => 1]));

        $this->assertSame(25, $result->lines[0]->discountPercent);
        $this->assertSame(750, $result->lines[0]->lineTotal);
        $this->assertSame(750, $result->itemsTotal);
        $this->assertSame(1050, $result->total);
        $this->assertSame([1050, 0], $this->amounts($result->payments));
    }

    public function testPromocodeBeatsCategoryAndRegisteredAddsFive(): void
    {
        $calculator = $this->calculator(
            [$this->product(1, 1000, 1, [2])],
            [2 => 10],
            $this->promocode('BIG20', 20, null),
            [1 => $this->customer(1, true)],
        );

        $result = $calculator->calculate(new CartInput(1, 'BIG20', 'standard', [1 => 1]));

        $this->assertSame(25, $result->lines[0]->discountPercent);
        $this->assertSame('promocode', $result->lines[0]->discountSource);
        $this->assertSame(750, $result->lines[0]->lineTotal);
        $this->assertTrue($result->promo['applied']);
    }

    public function testPromocodeMinOrderAmountShortfallAndExactThreshold(): void
    {
        $calculator = $this->calculator(
            [$this->product(1, 1000, 1, [])],
            [],
            $this->promocode('BIG20', 20, 3000),
            [],
        );

        $low = $calculator->calculate(new CartInput(null, 'BIG20', 'standard', [1 => 2]));
        $this->assertFalse($low->promo['applied']);
        $this->assertSame('min_order_amount', $low->promo['reason'] ?? null);
        $this->assertSame(1000, $low->promo['shortfall'] ?? null);
        $this->assertSame(2000, $low->lines[0]->lineTotal);

        $exact = $calculator->calculate(new CartInput(null, 'BIG20', 'standard', [1 => 3]));
        $this->assertTrue($exact->promo['applied']);
        $this->assertSame(20, $exact->promo['percent']);
        $this->assertSame(2400, $exact->lines[0]->lineTotal);
    }

    public function testExpiredPromocodeIsRejected(): void
    {
        $calculator = $this->calculator(
            [$this->product(1, 1000, 1, [])],
            [],
            $this->promocode('OLD15', 15, null, '2026-05-31'),
            [],
        );

        try {
            $calculator->calculate(new CartInput(null, 'OLD15', 'standard', [1 => 1]));
            $this->fail('Ожидалась ошибка просроченного промокода');
        } catch (CartException $exception) {
            $this->assertSame('invalid_promocode', $exception->errorCode);
        }
    }

    public function testThresholdsUseRawSubtotalAndDeliveryBecomesFree(): void
    {
        $calculator = $this->calculator(
            [$this->product(1, 5000, 1, [2])],
            [2 => 20],
            null,
            [],
        );

        $result = $calculator->calculate(new CartInput(null, null, 'standard', [1 => 1]));

        $this->assertSame(5000, $result->subtotal);
        $this->assertSame(4000, $result->itemsTotal);
        $this->assertSame(1000, $result->discountTotal);
        $this->assertSame(0, $result->delivery['cost']);
        $this->assertTrue($result->delivery['is_free']);
        $this->assertNull($result->gift);
    }

    public function testLineRoundingIsHalfUp(): void
    {
        $calculator = $this->calculator(
            [$this->product(1, 101, 1, [2])],
            [2 => 50],
            null,
            [],
        );

        $result = $calculator->calculate(new CartInput(null, null, 'standard', [1 => 1]));

        $this->assertSame(51, $result->lines[0]->lineTotal);
    }

    public function testGiftAtThresholdDoesNotAffectPayments(): void
    {
        $calculator = $this->calculator(
            [
                $this->product(1, 4000, 1, []),
                $this->product(2, 3000, 2, []),
            ],
            [],
            null,
            [],
        );

        $result = $calculator->calculate(new CartInput(null, null, 'standard', [1 => 1, 2 => 1]));

        $this->assertSame(7000, $result->subtotal);
        $this->assertSame(2, count($result->lines) - 1);
        $giftLine = $result->lines[2];
        $this->assertTrue($giftLine->isGift);
        $this->assertSame(0, $giftLine->lineTotal);
        $this->assertSame(10, $result->gift['product_id'] ?? null);
        $this->assertSame(0, $result->delivery['cost']);
        $this->assertSame([4000, 3000], $this->amounts($result->payments));
        $this->assertSame(array_sum($this->amounts($result->payments)), $result->total);
    }

    public function testGuestDoesNotGetRegisteredDiscount(): void
    {
        $calculator = $this->calculator(
            [$this->product(1, 1000, 1, [2])],
            [2 => 20],
            null,
            [1 => $this->customer(1, true)],
        );

        $result = $calculator->calculate(new CartInput(null, null, 'standard', [1 => 1]));

        $this->assertSame(20, $result->lines[0]->discountPercent);
        $this->assertSame(800, $result->lines[0]->lineTotal);
    }

    public function testRegisteredOnlyHasNoneAsSource(): void
    {
        $calculator = $this->calculator(
            [$this->product(1, 1000, 1, [])],
            [],
            null,
            [1 => $this->customer(1, true)],
        );

        $result = $calculator->calculate(new CartInput(1, null, 'standard', [1 => 1]));

        $this->assertSame(5, $result->lines[0]->discountPercent);
        $this->assertSame('none', $result->lines[0]->discountSource);
    }

    /**
     * @param Product[] $products
     * @param array<int, int> $promotionPercents
     * @param Customer[] $customers
     */
    private function calculator(
        array $products,
        array $promotionPercents,
        ?Promocode $promocode,
        array $customers,
    ): CartCalculator {
        $productsById = [];
        foreach ($products as $product) {
            $productsById[(int) $product->id] = $product;
        }
        $customersById = [];
        foreach ($customers as $customer) {
            $customersById[(int) $customer->id] = $customer;
        }

        $catalog = new class ($productsById, $this->categories(), $this->entities(), $this->product(10, 690, 2, [], 'Шейкер')) implements CatalogRepositoryInterface {
            /**
             * @param array<int, Product> $products
             * @param array<int, array{id: int, parent_id: int|null, is_hidden: bool}> $categories
             * @param array<int, LegalEntity> $entities
             */
            public function __construct(
                private readonly array $products,
                private readonly array $categories,
                private readonly array $entities,
                private readonly Product $gift,
            ) {
            }

            public function findProductsByIds(array $ids): array
            {
                return array_intersect_key($this->products, array_flip($ids));
            }

            public function findAllProducts(): array
            {
                return $this->products;
            }

            public function findGiftProductIds(): array
            {
                return [10];
            }

            public function findGiftProduct(): ?Product
            {
                return $this->gift;
            }

            public function findAllCategories(): array
            {
                $result = [];
                foreach ($this->categories as $id => $data) {
                    $result[$id] = new Category([
                        'id' => $data['id'],
                        'parent_id' => $data['parent_id'],
                        'is_hidden' => $data['is_hidden'],
                    ]);
                }

                return $result;
            }

            public function findAllLegalEntities(): array
            {
                return $this->entities;
            }
        };

        $promotions = new class ($promotionPercents) implements PromotionRepositoryInterface {
            /**
             * @param array<int, int> $percents
             */
            public function __construct(private readonly array $percents)
            {
            }

            public function findActivePercentByCategory(DateTimeImmutable $now): array
            {
                return $this->percents;
            }
        };

        $promocodes = new class ($promocode) implements PromocodeRepositoryInterface {
            public function __construct(private readonly ?Promocode $promocode)
            {
            }

            public function findByCode(string $code): ?Promocode
            {
                return $this->promocode !== null && $this->promocode->code === $code ? $this->promocode : null;
            }
        };

        $customersRepository = new class ($customersById) implements CustomerRepositoryInterface {
            /**
             * @param array<int, Customer> $customers
             */
            public function __construct(private readonly array $customers)
            {
            }

            public function findById(int $id): ?Customer
            {
                return $this->customers[$id] ?? null;
            }

            public function findAll(): array
            {
                return $this->customers;
            }
        };

        $settings = new class () implements SettingsRepositoryInterface {
            /**
             * @return array<string, int>
             */
            private function values(): array
            {
                return [
                    'delivery_standard_cost' => 300,
                    'delivery_express_cost' => 600,
                    'free_delivery_threshold' => 5000,
                    'gift_threshold' => 7000,
                    'registered_discount_percent' => 5,
                ];
            }

            public function findAll(): array
            {
                return array_map('strval', $this->values());
            }

            public function findInt(string $key, int $default = 0): int
            {
                return $this->values()[$key] ?? $default;
            }
        };

        return new CartCalculator(
            $catalog,
            $customersRepository,
            $promocodes,
            $promotions,
            $settings,
            new DiscountResolver(),
            new DeliveryCalculator(),
            new GiftResolver(),
            new PaymentSplitter(),
            new Clock(new DateTimeImmutable(self::NOW, new DateTimeZone('Europe/Moscow'))),
        );
    }

    private function product(int $id, int $price, int $entityId, array $categoryIds, string $name = 'Товар'): Product
    {
        $product = new Product([
            'id' => $id,
            'name' => $name,
            'price' => $price,
            'legal_entity_id' => $entityId,
            'is_gift' => false,
            'sku' => 'SKU-' . $id,
        ]);

        $categories = [];
        foreach ($categoryIds as $categoryId) {
            $categories[] = new Category([
                'id' => $categoryId,
                'name' => 'Категория ' . $categoryId,
                'is_hidden' => false,
                'sort' => 0,
            ]);
        }
        $product->populateRelation('categories', $categories);
        $product->populateRelation('legalEntity', $this->entities()[$entityId]);

        return $product;
    }

    private function customer(int $id, bool $registered): Customer
    {
        return new Customer(['id' => $id, 'name' => 'Покупатель', 'is_registered' => $registered]);
    }

    private function promocode(string $code, int $percent, ?int $min, string $dateTo = '2026-12-31'): Promocode
    {
        return new Promocode([
            'code' => $code,
            'percent' => $percent,
            'date_from' => '2026-01-01',
            'date_to' => $dateTo,
            'min_order_amount' => $min,
        ]);
    }

    /**
     * @return array<int, array{id: int, parent_id: int|null, is_hidden: bool}>
     */
    private function categories(): array
    {
        return [
            1 => ['id' => 1, 'parent_id' => null, 'is_hidden' => false],
            2 => ['id' => 2, 'parent_id' => 1, 'is_hidden' => false],
            3 => ['id' => 3, 'parent_id' => 2, 'is_hidden' => false],
        ];
    }

    /**
     * @return array<int, LegalEntity>
     */
    private function entities(): array
    {
        return [
            1 => new LegalEntity(['id' => 1, 'name' => 'СпортПит']),
            2 => new LegalEntity(['id' => 2, 'name' => 'Мерч']),
        ];
    }

    /**
     * @param object[] $payments
     * @return int[]
     */
    private function amounts(array $payments): array
    {
        return array_map(static fn (object $payment): int => (int) $payment->amount, $payments);
    }
}
