<script setup>
import { computed } from 'vue'
import { money } from '../format.js'

// Панель итогов: строки, скидки, подарок, доставка, пороги и два платежа.
const props = defineProps({
  result: { type: Object, default: null },
  thresholds: { type: Object, default: () => ({}) },
  rawSubtotal: { type: Number, default: 0 },
  deliveryMethod: { type: String, default: 'standard' },
  calculating: { type: Boolean, default: false },
  empty: { type: Boolean, default: false },
})

const lines = computed(() => props.result?.lines ?? [])
const gift = computed(() => props.result?.gift ?? null)
const toFreeDelivery = computed(() => Math.max(0, Number(props.thresholds.free_delivery || 0) - props.rawSubtotal))
const toGift = computed(() => Math.max(0, Number(props.thresholds.gift || 0) - props.rawSubtotal))
const deliveryLabel = computed(() => (props.deliveryMethod === 'express' ? 'экспресс' : 'обычная'))

const sources = {
  none: 'без скидки',
  category: 'акция категории',
  promocode: 'промокод',
}

function sourceLabel(source) {
  return sources[source] || 'без скидки'
}
</script>

<template>
  <div class="summary-card">
    <div class="summary-head">
      <h2 class="section__title section__title--small">Ваш заказ</h2>
      <span v-if="calculating" class="summary-spinner" title="Пересчитываем">…</span>
    </div>

    <template v-if="result">
      <div class="summary-lines">
        <div
          v-for="line in lines"
          :key="`${line.product_id}-${line.is_gift ? 'gift' : 'item'}`"
          class="summary-line"
          :class="{ 'summary-line--gift': line.is_gift }"
        >
          <div class="summary-line__row">
            <span class="summary-line__name">{{ line.name }}</span>
            <strong class="summary-line__price" :class="{ 'summary-line__price--free': line.is_gift }">
              {{ money(line.line_total) }}
            </strong>
          </div>
          <div class="summary-line__row summary-line__row--meta">
            <span class="muted">{{ line.qty }} шт. × {{ money(line.price) }}</span>
            <span v-if="line.is_gift" class="tag tag--gift">Подарок</span>
            <span v-else-if="line.discount_percent > 0" class="tag tag--sale">
              −{{ line.discount_percent }}% · {{ sourceLabel(line.discount_source) }}
            </span>
            <span v-else class="muted">без скидки</span>
          </div>
        </div>
      </div>

      <p v-if="gift" class="hint hint--gift">Подарок: {{ gift.name }}</p>

      <div class="summary-totals">
        <div class="row"><span>Товары</span><span>{{ money(result.subtotal) }}</span></div>
        <div class="row row--discount"><span>Скидка</span><span>−{{ money(result.discount_total) }}</span></div>
        <div class="row"><span>Доставка · {{ deliveryLabel }}</span>
          <span :class="{ 'row--free': result.delivery.is_free }">
            {{ result.delivery.is_free ? 'Бесплатно' : money(result.delivery.cost) }}
          </span>
        </div>
      </div>

      <div v-if="toFreeDelivery > 0 || toGift > 0" class="hints">
        <p v-if="toFreeDelivery > 0" class="hint">До бесплатной доставки {{ money(toFreeDelivery) }}</p>
        <p v-if="toGift > 0" class="hint">До подарка {{ money(toGift) }}</p>
      </div>

      <div class="summary-total">
        <span>Итого</span>
        <strong>{{ money(result.total) }}</strong>
      </div>

      <div class="payments">
        <h3 class="payments__title">Оплата двумя платежами</h3>
        <div v-for="payment in result.payments" :key="payment.legal_entity_id" class="row">
          <span>{{ payment.name }}</span>
          <span>{{ money(payment.amount) }}</span>
        </div>
      </div>
    </template>

    <div v-else class="state">
      {{ calculating ? 'Пересчитываем…' : empty ? 'Корзина пуста. Добавьте товары из каталога.' : 'Здесь появится расчёт заказа.' }}
    </div>
  </div>
</template>
