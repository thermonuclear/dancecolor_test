<?php

declare(strict_types=1);

namespace app\forms;

use app\dto\CartInput;
use app\repositories\CatalogRepositoryInterface;
use app\repositories\CustomerRepositoryInterface;
use LogicException;
use yii\base\Model;

/**
 * Валидация и нормализация запроса расчёта корзины.
 */
final class CartRequestForm extends Model
{
    /**
     * Сырые значения запроса: типы проверяются правилами валидации.
     *
     * @var mixed
     */
    public mixed $customer_id = null;

    /**
     * @var mixed
     */
    public mixed $promocode = null;

    /**
     * @var mixed
     */
    public mixed $delivery = null;

    /**
     * @var mixed
     */
    public $items = null;

    /**
     * @var array<int, int>|null
     */
    private ?array $normalizedItems = null;

    public function __construct(
        private readonly CustomerRepositoryInterface $customers,
        private readonly CatalogRepositoryInterface $catalog,
        $config = [],
    ) {
        parent::__construct($config);
    }

    public function formName(): string
    {
        return '';
    }

    /**
     * @return list<array<mixed>>
     */
    public function rules(): array
    {
        return [
            [['delivery'], 'required', 'message' => 'Укажите способ доставки'],
            [['delivery'], 'in', 'range' => ['standard', 'express'], 'message' => 'Неизвестный способ доставки'],
            [['customer_id'], 'integer', 'min' => 1],
            [['customer_id'], 'validateCustomer'],
            [['promocode'], 'string', 'max' => 32],
            [['items'], 'validateItems', 'skipOnEmpty' => false],
        ];
    }

    /**
     * Коды промокодов хранятся в верхнем регистре; нескалярные значения отклоняются заранее.
     */
    public function beforeValidate(): bool
    {
        $this->guardRawTypes();

        if (is_string($this->promocode)) {
            $code = strtoupper(trim($this->promocode));
            $this->promocode = $code === '' ? null : $code;
        }

        return parent::beforeValidate();
    }

    /**
     * Пустые контейнеры и пустая строка не должны пропускаться правилами с skipOnEmpty.
     */
    private function guardRawTypes(): void
    {
        if ($this->customer_id !== null && !is_scalar($this->customer_id)) {
            $this->addError('customer_id', 'Некорректный идентификатор покупателя');
        } elseif ($this->customer_id === '') {
            $this->addError('customer_id', 'Некорректный идентификатор покупателя');
        }

        if ($this->promocode !== null && !is_scalar($this->promocode)) {
            $this->addError('promocode', 'Некорректный промокод');
        }

        if ($this->delivery !== null && !is_scalar($this->delivery)) {
            $this->addError('delivery', 'Некорректный способ доставки');
        }
    }

    /**
     * Покупатель должен существовать, если передан.
     */
    public function validateCustomer(string $attribute): void
    {
        if ($this->customer_id === null) {
            return;
        }

        $id = is_int($this->customer_id) || is_string($this->customer_id) ? (int) $this->customer_id : null;
        if ($id === null || $this->customers->findById($id) === null) {
            $this->addError($attribute, 'Покупатель не найден');
        }
    }

    /**
     * Строки корзины: Existence, диапазон qty, объединение дублей, запрет подарков.
     */
    public function validateItems(string $attribute): void
    {
        if (!is_array($this->items) || $this->items === []) {
            $this->addError($attribute, 'Корзина пуста');

            return;
        }

        $normalized = [];
        foreach ($this->items as $item) {
            if (!is_array($item) || !array_key_exists('product_id', $item) || !array_key_exists('qty', $item)) {
                $this->addError($attribute, 'Некорректная строка корзины');

                return;
            }

            $productId = filter_var($item['product_id'], FILTER_VALIDATE_INT);
            $qty = filter_var($item['qty'], FILTER_VALIDATE_INT);
            if ($productId === false || $productId < 1 || $qty === false || $qty < 1 || $qty > 100) {
                $this->addError($attribute, 'product_id и qty должны быть целыми: qty от 1 до 100');

                return;
            }

            $normalized[$productId] = ($normalized[$productId] ?? 0) + $qty;
        }

        foreach ($normalized as $qty) {
            if ($qty > 100) {
                $this->addError($attribute, 'Суммарное количество товара не должно превышать 100');

                return;
            }
        }

        $ids = array_keys($normalized);
        $existing = $this->catalog->findProductsByIds($ids);
        foreach ($ids as $id) {
            if (!isset($existing[$id])) {
                $this->addError($attribute, 'Товар не найден');

                return;
            }
        }

        if (array_intersect($ids, $this->catalog->findGiftProductIds()) !== []) {
            $this->addError($attribute, 'Товар-подарок нельзя добавить в корзину');

            return;
        }

        $this->normalizedItems = $normalized;
    }

    /**
     * Вход расчёта после успешной валидации.
     */
    public function toCartInput(): CartInput
    {
        if ($this->normalizedItems === null || !is_string($this->delivery)) {
            throw new LogicException('Форма не прошла валидацию');
        }

        $customerId = $this->customer_id;
        $promocode = $this->promocode;
        if (!is_int($customerId) && !is_string($customerId) && $customerId !== null) {
            throw new LogicException('Форма не прошла валидацию');
        }

        return new CartInput(
            $customerId === null ? null : (int) $customerId,
            is_string($promocode) ? $promocode : null,
            $this->delivery,
            $this->normalizedItems,
        );
    }
}
