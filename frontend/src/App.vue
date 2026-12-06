<script setup>
import { computed, onMounted, ref } from 'vue'
import { getCatalog } from './api.js'
import ProductCard from './components/ProductCard.vue'

// Каталог и корзина живут на одной странице: слева товары, справа — итоги.
const catalog = ref(null)
const loading = ref(true)
const loadError = ref('')

const products = computed(() => catalog.value?.products ?? [])

async function loadCatalog() {
  loading.value = true
  loadError.value = ''
  try {
    catalog.value = await getCatalog()
  } catch (error) {
    loadError.value = error.message
  } finally {
    loading.value = false
  }
}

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

        <section class="section">
          <div class="section__head">
            <h2 class="section__title section__title--small">Каталог</h2>
            <span v-if="products.length" class="muted">{{ products.length }} товаров</span>
          </div>

          <div v-if="loading" class="state">Загружаем каталог…</div>
          <div v-else-if="loadError" class="state state--error">
            {{ loadError }}
            <button type="button" class="button button--ghost" @click="loadCatalog">Повторить</button>
          </div>
          <div v-else class="product-grid">
            <ProductCard v-for="product in products" :key="product.id" :product="product" />
          </div>
        </section>
      </div>

      <aside class="layout__aside">
        <div class="summary-card">
          <h2 class="section__title section__title--small">Ваш заказ</h2>
          <p class="muted">Добавьте товары из каталога, чтобы увидеть расчёт.</p>
        </div>
      </aside>
    </main>
  </div>
</template>
