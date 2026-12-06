<?php

declare(strict_types=1);

namespace app\repositories;

use app\models\Category;
use app\models\LegalEntity;
use app\models\Product;

/**
 * Контракт запросов каталога.
 */
interface CatalogRepositoryInterface
{
    /**
     * @param int[] $ids
     * @return array<int, Product>
     */
    public function findProductsByIds(array $ids): array;

    /**
     * @return array<int, Product>
     */
    public function findAllProducts(): array;

    /**
     * @return int[]
     */
    public function findGiftProductIds(): array;

    public function findGiftProduct(): ?Product;

    /**
     * @return array<int, Category>
     */
    public function findAllCategories(): array;

    /**
     * @return array<int, LegalEntity>
     */
    public function findAllLegalEntities(): array;
}
