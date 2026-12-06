<?php

declare(strict_types=1);

namespace app\services;

use app\dto\CartInput;
use app\dto\CartLineResult;
use app\dto\CartResult;
use app\dto\GiftProduct;
use app\models\Category;
use app\models\LegalEntity;
use app\repositories\CatalogRepositoryInterface;
use app\repositories\CustomerRepositoryInterface;
use app\repositories\PromocodeRepositoryInterface;
use app\repositories\PromotionRepositoryInterface;
use app\repositories\SettingsRepositoryInterface;
use DateTimeImmutable;

/**
 * Оркестратор расчёта корзины: правила между сервисами здесь, запросы к БД — в репозиториях.
 */
final class CartCalculator
{
    public function __construct(
        private readonly CatalogRepositoryInterface $catalog,
        private readonly CustomerRepositoryInterface $customers,
        private readonly PromocodeRepositoryInterface $promocodes,
        private readonly PromotionRepositoryInterface $promotions,
        private readonly SettingsRepositoryInterface $settings,
        private readonly DiscountResolver $discountResolver,
        private readonly DeliveryCalculator $deliveryCalculator,
        private readonly GiftResolver $giftResolver,
        private readonly PaymentSplitter $paymentSplitter,
        private readonly Clock $clock,
    ) {
    }

    /**
     * Расчёт корзины по фиксированному контракту API.
     */
    public function calculate(CartInput $input): CartResult
    {
        $now = $this->clock->now();
        $standardCost = $this->settings->findInt('delivery_standard_cost', 300);
        $expressCost = $this->settings->findInt('delivery_express_cost', 600);
        $freeThreshold = $this->settings->findInt('free_delivery_threshold', 5000);
        $giftThreshold = $this->settings->findInt('gift_threshold', 7000);
        $registeredPercent = $this->settings->findInt('registered_discount_percent', 5);

        $products = $this->catalog->findProductsByIds(array_keys($input->items));

        // Сумма до скидок: все пороги считаются от неё.
        $subtotalRaw = 0;
        foreach ($input->items as $productId => $qty) {
            $product = $products[$productId] ?? null;
            if ($product === null) {
                throw CartException::unknownProduct($productId);
            }
            $subtotalRaw += (int) $product->price * $qty;
        }

        $promo = $this->resolvePromo($input->promocode, $subtotalRaw, $now);
        $promoPercent = $promo['applied'] ? $promo['percent'] : 0;

        $registered = false;
        if ($input->customerId !== null) {
            $customer = $this->customers->findById($input->customerId);
            $registered = $customer !== null && (bool) $customer->is_registered;
        }

        $categories = $this->categoryMap();
        $promotionsByCategory = $this->promotions->findActivePercentByCategory($now);

        $lines = [];
        $itemsByEntity = [];
        foreach ($input->items as $productId => $qty) {
            $product = $products[$productId];
            /** @var Category[] $productCategories */
            $productCategories = $product->categories;
            $categoryIds = array_map(static fn (Category $category): int => (int) $category->id, $productCategories);

            $discount = $this->discountResolver->resolve(
                $categoryIds,
                $categories,
                $promotionsByCategory,
                $promoPercent,
                $registered,
                $registeredPercent,
            );

            $lineRaw = (int) $product->price * $qty;
            $lineTotal = (int) round($lineRaw * (100 - $discount->percent) / 100, 0, PHP_ROUND_HALF_UP);
            /** @var LegalEntity $legalEntity */
            $legalEntity = $product->legalEntity;
            $entityId = (int) $legalEntity->id;
            $lines[] = new CartLineResult(
                $productId,
                (string) $product->name,
                (int) $product->price,
                $qty,
                $discount->percent,
                $discount->source,
                $lineTotal,
                false,
                $entityId,
            );
            $itemsByEntity[$entityId] = ($itemsByEntity[$entityId] ?? 0) + $lineTotal;
        }

        $itemsTotal = 0;
        foreach ($lines as $line) {
            $itemsTotal += $line->lineTotal;
        }
        $discountTotal = $subtotalRaw - $itemsTotal;

        $giftProduct = $this->catalog->findGiftProduct();
        $gift = $this->giftResolver->resolve(
            $subtotalRaw,
            $giftThreshold,
            $giftProduct === null ? null : new GiftProduct((int) $giftProduct->id, (string) $giftProduct->name),
        );
        if ($gift !== null) {
            $lines[] = new CartLineResult($gift->id, $gift->name, 0, 1, 0, 'none', 0, true, 0);
        }

        $delivery = $this->deliveryCalculator->calculate(
            $input->delivery,
            $subtotalRaw,
            $standardCost,
            $expressCost,
            $freeThreshold,
        );

        $total = $itemsTotal + $delivery->cost;
        $entityNames = array_map(
            static fn (LegalEntity $entity): string => (string) $entity->name,
            $this->catalog->findAllLegalEntities(),
        );
        $payments = $this->paymentSplitter->split($itemsByEntity, $entityNames, $delivery->cost, $itemsTotal);

        return new CartResult(
            $lines,
            $subtotalRaw,
            $discountTotal,
            $itemsTotal,
            $delivery->toArray(),
            $gift?->toArray(),
            $promo,
            $total,
            $payments,
        );
    }

    /**
     * Проверка промокода: неизвестный/просроченный — ошибка, слишком маленькая сумма — без применения.
     *
     * @return array{applied: bool, percent: int, reason?: string, shortfall?: int}
     */
    private function resolvePromo(?string $code, int $subtotalRaw, DateTimeImmutable $now): array
    {
        if ($code === null || $code === '') {
            return ['applied' => false, 'percent' => 0];
        }

        $promocode = $this->promocodes->findByCode($code);
        if ($promocode === null || !$promocode->isActiveAt($now)) {
            throw CartException::invalidPromocode($code);
        }

        $minOrderAmount = $promocode->min_order_amount === null ? null : (int) $promocode->min_order_amount;
        if ($minOrderAmount !== null && $minOrderAmount > $subtotalRaw) {
            return [
                'applied' => false,
                'percent' => 0,
                'reason' => 'min_order_amount',
                'shortfall' => $minOrderAmount - $subtotalRaw,
            ];
        }

        return ['applied' => true, 'percent' => (int) $promocode->percent];
    }

    /**
     * Карта категорий для обхода дерева без обращений к БД.
     *
     * @return array<int, array{id: int, parent_id: int|null, is_hidden: bool}>
     */
    private function categoryMap(): array
    {
        $result = [];
        foreach ($this->catalog->findAllCategories() as $category) {
            $id = (int) $category->id;
            $result[$id] = [
                'id' => $id,
                'parent_id' => $category->parent_id === null ? null : (int) $category->parent_id,
                'is_hidden' => (bool) $category->is_hidden,
            ];
        }

        return $result;
    }
}
