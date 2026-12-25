export const cartKey = item => item.lineKey ?? `${item.id}-${item.colorName}`
export const inUnit = (cm, unit) => +(cm / (unit === 'in' ? 2.54 : 1)).toFixed(2)
export const rowLabel = (row, ar) => [ar ? row.color_ar : row.color, row.size === 'Custom Size' && ar ? 'مقاس خاص' : row.size, row.sku].join(' · ')
export function jacketLine(row, jacket) {
  return {
    variantId: row.id, size: row.size, sku: row.sku, colorName: row.color, colorAr: row.color_ar,
    price: row.price, lineKey: row.size === 'Custom Size' ? crypto.randomUUID() : 'variant:' + row.id,
    ...(row.size === 'Custom Size' ? { tailoring: { limits: jacket.limits, guide: jacket.guide } } : {}),
  }
}
export function orderOptions(item, measurements) {
  if (!item.variantId) return {}
  return { variant_id: item.variantId, quoted_price: item.price, ...(item.tailoring ? { measurements } : {}) }
}
