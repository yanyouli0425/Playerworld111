export const pricePresets = [
  { min: 0, max: 50, label: '¥0–50', caption: '轻松体验' },
  { min: 51, max: 100, label: '¥51–100', caption: '经济划算' },
  { min: 101, max: 200, label: '¥101–200', caption: '多人套餐' },
]

export function parsePriceBounds(minimum, maximum) {
  const parse = value => {
    if (value === '' || value === null || value === undefined) return null
    const amount = Number(value)
    if (!Number.isSafeInteger(amount) || amount < 0) throw new Error('请输入大于或等于 0 的整数价格。')
    return amount
  }
  const min = parse(minimum), max = parse(maximum)
  if (min !== null && max !== null && min > max) throw new Error('最低价不能高于最高价。')
  return { min, max }
}

export function matchesPriceBounds(price, bounds) {
  return (bounds.min === null || price >= bounds.min) && (bounds.max === null || price <= bounds.max)
}
