<?php

declare(strict_types=1);

namespace app\services;

use app\models\Category;
use app\models\Customer;
use app\models\Product;
use app\repositories\CatalogRepositoryInterface;
use app\repositories\CustomerRepositoryInterface;
use app\repositories\PromotionRepositoryInterface;
use app\repositories\SettingsRepositoryInterface;

/**
 * Данные для страницы каталога: товары, покупатели, тарифы и пороги.
 */
final class CatalogService
{
    public function __construct(
        private readonly CatalogRepositoryInterface $catalog,
        private readonly CustomerRepositoryInterface $customers,
        private readonly PromotionRepositoryInterface $promotions,
        private readonly SettingsRepositoryInterface $settings,
        private readonly DiscountResolver $discountResolver,
        private readonly Clock $clock,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function getCatalog(): array
    {
        $categoryMap = [];
        foreach ($this->catalog->findAllCategories() as $category) {
            $id = (int) $category->id;
            $categoryMap[$id] = [
                'id' => $id,
                'parent_id' => $category->parent_id === null ? null : (int) $category->parent_id,
                'is_hidden' => (bool) $category->is_hidden,
            ];
        }
        $activePromotions = $this->promotions->findActivePercentByCategory($this->clock->now());

        $products = [];
        foreach ($this->catalog->findAllProducts() as $product) {
            /** @var Category[] $productCategories */
            $productCategories = $product->categories;
            $categoryIds = array_map(static fn (Category $category): int => (int) $category->id, $productCategories);
            $products[] = [
                'id' => (int) $product->id,
                'name' => (string) $product->name,
                'price' => (int) $product->price,
                'sku' => (string) $product->sku,
                'is_gift' => (bool) $product->is_gift,
                'legal_entity_id' => (int) $product->legal_entity_id,
                'categories' => array_map(
                    static fn (Category $category): array => [
                        'id' => (int) $category->id,
                        'name' => (string) $category->name,
                    ],
                    $productCategories,
                ),
                'promotion_percent' => $this->discountResolver->categoryPercent(
                    $categoryIds,
                    $categoryMap,
                    $activePromotions,
                ),
            ];
        }

        $customers = array_map(
            static fn (Customer $customer): array => [
                'id' => (int) $customer->id,
                'name' => (string) $customer->name,
                'is_registered' => (bool) $customer->is_registered,
            ],
            array_values($this->customers->findAll()),
        );

        return [
            'products' => $products,
            'customers' => $customers,
            'delivery' => [
                'standard' => [
                    'cost' => $this->settings->findInt('delivery_standard_cost', 300),
                    'free_threshold' => $this->settings->findInt('free_delivery_threshold', 5000),
                ],
                'express' => ['cost' => $this->settings->findInt('delivery_express_cost', 600)],
            ],
            'thresholds' => [
                'free_delivery' => $this->settings->findInt('free_delivery_threshold', 5000),
                'gift' => $this->settings->findInt('gift_threshold', 7000),
            ],
            'registered_discount_percent' => $this->settings->findInt('registered_discount_percent', 5),
            'currency' => 'RUB',
        ];
    }
}
