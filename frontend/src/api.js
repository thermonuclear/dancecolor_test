// Обёртки над API: все запросы идут через ajax, без перезагрузки страницы.

export async function getCatalog() {
  const response = await fetch('/api/catalog', {
    headers: { Accept: 'application/json' },
  })
  if (!response.ok) {
    throw new Error('Не удалось загрузить каталог. Попробуйте ещё раз.')
  }
  return response.json()
}

export async function calculateCart(payload, signal) {
  const response = await fetch('/api/cart/calculate', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      Accept: 'application/json',
    },
    body: JSON.stringify(payload),
    signal,
  })

  const data = await response.json().catch(() => null)
  if (!response.ok) {
    const error = new Error(data?.error?.message || 'Не удалось рассчитать корзину.')
    const code = data?.error?.code || ''
    const details = data?.error?.details || {}
    // Ошибку промокода показываем прямо под полем ввода.
    error.isPromoError = /promo/i.test(code) || Object.keys(details).some((key) => /promo/i.test(key))
    throw error
  }
  return data
}
