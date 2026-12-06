<?php

declare(strict_types=1);

namespace app\repositories;

use app\models\Category;
use app\models\LegalEntity;
use app\models\Product;

/**
 * Запросы каталога: товары с категориями и юрлицами без N+1.
 */
final class CatalogRepository implements CatalogRepositoryInterface
{
    /**
     * Товары по id с жадной загрузкой категорий и юрлиц, индексированы по id.
     *
     * @param int[] $ids
     * @return array<int, Product>
     */
    public function findProductsByIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        /** @var Product[] $products */
        $products = Product::find()
            ->andWhere(['id' => $ids])
            ->with(['categories', 'legalEntity'])
            ->all();

        return $this->indexById($products);
    }

    /**
     * Все товары каталога с категориями и юрлицами.
     *
     * @return array<int, Product>
     */
    public function findAllProducts(): array
    {
        /** @var Product[] $products */
        $products = Product::find()
            ->with(['categories', 'legalEntity'])
            ->orderBy(['id' => SORT_ASC])
            ->all();

        return $this->indexById($products);
    }

    /**
     * Идентификаторы товаров-подарков.
     *
     * @return int[]
     */
    public function findGiftProductIds(): array
    {
        /** @var int[] $ids */
        $ids = Product::find()->select('id')->andWhere(['is_gift' => true])->column();

        return array_map('intval', $ids);
    }

    /**
     * Товар-подарок (один на заказ).
     */
    public function findGiftProduct(): ?Product
    {
        /** @var Product|null $product */
        $product = Product::find()->andWhere(['is_gift' => true])->orderBy(['id' => SORT_ASC])->one();

        return $product;
    }

    /**
     * Все категории в порядке вывода.
     *
     * @return array<int, Category>
     */
    public function findAllCategories(): array
    {
        /** @var Category[] $categories */
        $categories = Category::find()->orderBy(['sort' => SORT_ASC, 'id' => SORT_ASC])->all();

        return $this->indexById($categories);
    }

    /**
     * Юрлица, индексированы по id.
     *
     * @return array<int, LegalEntity>
     */
    public function findAllLegalEntities(): array
    {
        /** @var LegalEntity[] $entities */
        $entities = LegalEntity::find()->orderBy(['id' => SORT_ASC])->all();

        return $this->indexById($entities);
    }

    /**
     * Индексация моделей по идентификатору.
     *
     * @template T of Product|Category|LegalEntity
     * @param T[] $models
     * @return array<int, T>
     */
    private function indexById(array $models): array
    {
        $result = [];
        foreach ($models as $model) {
            $result[(int) $model->id] = $model;
        }

        return $result;
    }
}
