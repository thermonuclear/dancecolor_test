// Цены в целых рублях: разделитель тысяч — пробел, знак ₽ после числа.
export function money(value) {
  const amount = Number(value) || 0
  return String(amount).replace(/\B(?=(\d{3})+(?!\d))/g, ' ') + ' ₽'
}
