<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { calculateCart, getCatalog } from './api.js'
import { money } from './format.js'
import { loadState, saveState } from './storage.js'
import ProductCard from './components/ProductCard.vue'
import OrderSummary from './components/OrderSummary.vue'

// Каталог и корзина на одной странице: слева выбор, справа — живой расчёт.
const saved = loadState() ?? { items: [], customerId: null, delivery: 'standard', promo: '' }
const catalog = ref(null)
const loadingCatalog = ref(true)
const catalogError = ref('')
const cart = ref(new Map(saved.items)) // product_id -> qty
const customerId = ref(saved.customerId)
const promoInput = ref(saved.promo)
const deliveryMethod = ref(saved.delivery)
const result = ref(null)
const calculating = ref(false)
const calcError = ref('')
const promoError = ref('')

const products = computed(() => catalog.value?.products ?? [])
const customers = computed(() => catalog.value?.customers ?? [])
const productMap = computed(() => new Map(products.value.map((product) => [product.id, product])))
const thresholds = computed(() => catalog.value?.thresholds ?? {})
const cartItems = computed(() => [...cart.value].map(([product_id, qty]) => ({ product_id, qty })))
const cartLines = computed(() => cartItems.value
  .map((item) => ({ ...item, product: productMap.value.get(item.product_id) }))
  .filter((item) => item.product))
const rawSubtotal = computed(() => cartLines.value.reduce((sum, item) => sum + item.product.price * item.qty, 0))
const cartEmpty = computed(() => cartItems.value.length === 0)
const shortfall = computed(() => (result.value?.promo?.reason === 'min_order_amount'
  ? Number(result.value.promo.shortfall || 0)
  : 0))
const promoApplied = computed(() => result.value?.promo?.applied === true)
const registeredDiscount = computed(() => Number(catalog.value?.registered_discount_percent || 0))

// Сохраняем корзину и параметры заказа сразу, без задержки расчёта.
function persist() {
  saveState({
    items: [...cart.value],
    customerId: customerId.value,
    delivery: deliveryMethod.value,
    promo: promoInput.value,
  })
}

// Пересчёт с задержкой: быстрое изменение количества не шлёт лишние запросы.
let debounceTimer = null
let activeController = null

function scheduleCalculate() {
  if (debounceTimer) clearTimeout(debounceTimer)
  if (activeController) activeController.abort()
  activeController = null
  calculating.value = false
  result.value = null
  calcError.value = ''
  promoError.value = ''
  if (cartEmpty.value) return
  debounceTimer = setTimeout(() => {
    debounceTimer = null
    runCalculate()
  }, 350)
}

async function runCalculate() {
  if (cartEmpty.value) return

  const payload = { delivery: deliveryMethod.value, items: cartItems.value }
  if (customerId.value !== null) payload.customer_id = Number(customerId.value)
  const promo = promoInput.value.trim().toUpperCase()
  if (promo) payload.promocode = promo

  const controller = new AbortController()
  activeController = controller
  calculating.value = true
  try {
    result.value = await calculateCart(payload, controller.signal)
  } catch (error) {
    if (error.name === 'AbortError') return
    result.value = null
    if (error.isPromoError) promoError.value = error.message
    else calcError.value = error.message
  } finally {
    if (activeController === controller) {
      activeController = null
      calculating.value = false
    }
  }
}

function updateQty(id, delta) {
  const next = new Map(cart.value)
  const qty = (next.get(id) || 0) + delta
  if (qty < 1) next.delete(id)
  else next.set(id, Math.min(qty, 100))
  cart.value = next
}

function addToCart(id) {
  updateQty(id, 1)
}

function removeFromCart(id) {
  const next = new Map(cart.value)
  next.delete(id)
  cart.value = next
}

// Полная очистка корзины: параметры заказа остаются как есть.
function clearCart() {
  cart.value = new Map()
}

// После загрузки каталога убираем несуществующие и подарочные позиции, а также неизвестного покупателя.
function pruneRestored() {
  const next = new Map()
  for (const [id, qty] of cart.value) {
    const product = productMap.value.get(id)
    if (product && !product.is_gift) next.set(id, qty)
  }
  if (next.size !== cart.value.size) cart.value = next
  if (customerId.value !== null && !customers.value.some((customer) => customer.id === customerId.value)) {
    customerId.value = null
  }
  persist()
  scheduleCalculate()
}

async function loadCatalog() {
  loadingCatalog.value = true
  catalogError.value = ''
  try {
    catalog.value = await getCatalog()
    pruneRestored()
  } catch (error) {
    catalogError.value = error.message
  } finally {
    loadingCatalog.value = false
  }
}

watch([cart, customerId, promoInput, deliveryMethod], () => {
  persist()
  scheduleCalculate()
})
onMounted(loadCatalog)
</script>

<template>
  <div class="page">
    <header class="header">
      <div class="header__inner">
        <a class="logo" href="/">DANCE<span>COLOR</span></a>
        <span class="header__caption">Спортивное питание и мерч</span>
      </div>
    </header>

    <main class="layout">
      <div class="layout__main">
        <section class="section">
          <h1 class="section__title">Корзина</h1>
          <p class="section__subtitle">Соберите заказ — стоимость пересчитается автоматически</p>
        </section>

        <section class="section controls">
          <h2 class="section__title section__title--small">Параметры заказа</h2>

          <div class="control-grid">
            <label class="field">
              <span class="field__label">Покупатель</span>
              <select v-model="customerId" class="input">
                <option :value="null">Гость без скидки</option>
                <option v-for="customer in customers" :key="customer.id" :value="customer.id">
                  {{ customer.name }}{{ customer.is_registered ? ` · −${registeredDiscount}%` : '' }}
                </option>
              </select>
            </label>

            <div class="field">
              <span class="field__label">Доставка</span>
              <div class="delivery-options">
                <label class="delivery-option">
                  <input v-model="deliveryMethod" type="radio" value="standard" />
                  <span>Обычная · {{ money(catalog?.delivery?.standard?.cost || 0) }}</span>
                </label>
                <label class="delivery-option">
                  <input v-model="deliveryMethod" type="radio" value="express" />
                  <span>Экспресс · {{ money(catalog?.delivery?.express?.cost || 0) }}</span>
                </label>
              </div>
              <p v-if="thresholds.free_delivery" class="field__hint">
                Обычная доставка бесплатна от {{ money(thresholds.free_delivery) }}
              </p>
            </div>

            <label class="field">
              <span class="field__label">Промокод</span>
              <input
                v-model="promoInput"
                type="text"
                class="input"
                :class="{ 'input--error': promoError }"
                placeholder="Например, BIG20"
                autocomplete="off"
              />
              <span v-if="promoApplied" class="field__ok">Промокод применён</span>
              <span v-if="shortfall > 0" class="field__hint field__hint--warn">
                До применения промокода не хватает {{ money(shortfall) }}
              </span>
              <span v-if="promoError" class="field-error">{{ promoError }}</span>
            </label>
          </div>

          <p v-if="calcError" class="field-error field-error--block">{{ calcError }}</p>
        </section>

        <section class="section">
          <div class="section__head">
            <h2 class="section__title section__title--small">Товары в корзине</h2>
            <div class="section__actions">
              <span v-if="!cartEmpty" class="muted">{{ cartItems.reduce((n, item) => n + item.qty, 0)}}
                шт. на {{ money(rawSubtotal) }}</span>
              <button
                v-if="!cartEmpty"
                type="button"
                class="button button--ghost button--clear"
                @click="clearCart"
              >Очистить корзину</button>
            </div>
          </div>

          <div v-if="cartEmpty" class="state">Корзина пуста. Добавьте товары из каталога ниже.</div>
          <div v-else class="cart-list">
            <div v-for="item in cartLines" :key="item.product_id" class="cart-item">
              <div class="cart-item__info">
                <strong>{{ item.product.name }}</strong>
                <span class="muted">{{ money(item.product.price) }} за шт.</span>
              </div>
              <div class="qty">
                <button type="button" aria-label="Уменьшить" @click="updateQty(item.product_id, -1)">−</button>
                <span>{{ item.qty }}</span>
                <button
                  type="button"
                  aria-label="Увеличить"
                  :disabled="item.qty >= 100"
                  @click="updateQty(item.product_id, 1)"
                >+</button>
              </div>
              <strong class="cart-item__sum">{{ money(item.product.price * item.qty) }}</strong>
              <button type="button" class="cart-item__remove" aria-label="Удалить" @click="removeFromCart(item.product_id)">
                ×
              </button>
            </div>
          </div>
        </section>

        <section class="section">
          <div class="section__head">
            <h2 class="section__title section__title--small">Каталог</h2>
            <span v-if="products.length" class="muted">{{ products.length }} товаров</span>
          </div>

          <div v-if="loadingCatalog" class="state">Загружаем каталог…</div>
          <div v-else-if="catalogError" class="state state--error">
            {{ catalogError }}
            <button type="button" class="button button--ghost" @click="loadCatalog">Повторить</button>
          </div>
          <div v-else class="product-grid">
            <ProductCard
              v-for="product in products"
              :key="product.id"
              :product="product"
              :in-cart="cart.get(product.id) || 0"
              @add="addToCart"
            />
          </div>
        </section>
      </div>

      <aside class="layout__aside">
        <OrderSummary
          :result="result"
          :thresholds="thresholds"
          :raw-subtotal="rawSubtotal"
          :delivery-method="deliveryMethod"
          :calculating="calculating"
          :empty="cartEmpty"
        />
      </aside>
    </main>
  </div>
</template>
