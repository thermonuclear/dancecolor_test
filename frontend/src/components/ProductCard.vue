<script setup>
import { money } from '../format.js'

// Карточка товара каталога. Товар-подарок нельзя добавить в корзину.
const props = defineProps({
  product: { type: Object, required: true },
  inCart: { type: Number, default: 0 },
})
const emit = defineEmits(['add'])
</script>

<template>
  <article class="product-card" :class="{ 'product-card--gift': product.is_gift }">
    <div class="product-card__visual">
      <span class="product-card__letter">{{ product.name.charAt(0) }}</span>
      <div class="product-card__top">
        <span v-if="product.is_gift" class="badge badge--gift">Подарок</span>
        <span v-else-if="product.promotion_percent > 0" class="badge badge--sale">
          −{{ product.promotion_percent }}%
        </span>
        <span v-else class="badge badge--plain">Без акции</span>
      </div>
    </div>

    <h3 class="product-card__name">{{ product.name }}</h3>
    <p class="product-card__sku">Артикул: {{ product.sku }}</p>

    <div class="product-card__categories">
      <span v-for="category in product.categories" :key="category.id" class="chip">
        {{ category.name }}
      </span>
    </div>

    <div class="product-card__bottom">
      <strong class="product-card__price">{{ money(product.price) }}</strong>
      <button
        v-if="!product.is_gift"
        type="button"
        class="button button--primary"
        @click="emit('add', props.product.id)"
      >
        {{ inCart > 0 ? `В корзине: ${inCart} · добавить` : 'В корзину' }}
      </button>
      <span v-else class="product-card__note">Добавляется автоматически</span>
    </div>
  </article>
</template>
