<?php

declare(strict_types=1);

namespace app\repositories;

use app\models\Customer;

/**
 * Контракт запросов покупателей.
 */
interface CustomerRepositoryInterface
{
    public function findById(int $id): ?Customer;

    /**
     * @return array<int, Customer>
     */
    public function findAll(): array;
}
