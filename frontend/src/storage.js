// Сохранение параметров заказа в localStorage: про чтение и запись знает только этот модуль.
export const STORAGE_KEY = 'dancecolor.order.v1'

function asInt(value) {
  return typeof value === 'number' && Number.isInteger(value) ? value : null
}

// Возвращает нормализованное состояние или null, если сохранённых данных нет/они негодны.
export function loadState() {
  try {
    const raw = localStorage.getItem(STORAGE_KEY)
    if (!raw) return null
    const data = JSON.parse(raw)
    if (!data || typeof data !== 'object' || Array.isArray(data)) return null

    const items = []
    if (Array.isArray(data.items)) {
      for (const pair of data.items) {
        if (!Array.isArray(pair) || pair.length !== 2) continue
        const id = asInt(pair[0])
        const qty = asInt(pair[1])
        if (id === null || qty === null) continue
        items.push([id, Math.max(1, Math.min(qty, 100))])
      }
    }

    return {
      items,
      customerId: asInt(data.customerId),
      delivery: data.delivery === 'express' ? 'express' : 'standard',
      promo: typeof data.promo === 'string' ? data.promo : '',
    }
  } catch {
    return null
  }
}

// Пишем состояние целиком; недоступное хранилище не должно ломать приложение.
export function saveState(state) {
  try {
    localStorage.setItem(STORAGE_KEY, JSON.stringify(state))
  } catch {
    // приватный режим или переполнение квоты — работает без сохранения
  }
}
