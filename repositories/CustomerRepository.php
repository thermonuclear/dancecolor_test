<?php

declare(strict_types=1);

namespace app\repositories;

use app\models\Customer;

/**
 * Запросы покупателей.
 */
final class CustomerRepository implements CustomerRepositoryInterface
{
    /**
     * Покупатель по id.
     */
    public function findById(int $id): ?Customer
    {
        /** @var Customer|null $customer */
        $customer = Customer::find()->andWhere(['id' => $id])->one();

        return $customer;
    }

    /**
     * Все покупатели для каталога.
     *
     * @return array<int, Customer>
     */
    public function findAll(): array
    {
        /** @var Customer[] $customers */
        $customers = Customer::find()->orderBy(['id' => SORT_ASC])->all();

        $result = [];
        foreach ($customers as $customer) {
            $result[(int) $customer->id] = $customer;
        }

        return $result;
    }
}
