const slot = 'al_checkout_pending_v1'

export async function checkoutAttempt(payload, storage = sessionStorage) {
  const business = Object.fromEntries(Object.entries(payload).filter(([key]) =>
    !key.startsWith('utm_') && !['meta_tracking', 'gclid', 'fbclid'].includes(key)))
  const sorted = value => Object.fromEntries(Object.entries(value).sort(([left], [right]) =>
    left === right ? 0 : left < right ? -1 : 1))
  const normalized = sorted({ ...business, items: business.items?.map(sorted) })
  const digest = await crypto.subtle.digest('SHA-256', new TextEncoder().encode(JSON.stringify(normalized)))
  const signature = Array.from(new Uint8Array(digest)).join('-')
  const previous = JSON.parse(storage.getItem(slot) || 'null')
  if (previous && (!previous.checkout_key || !previous.checkout_context || !previous.eventId)) {
    throw new Error('Pending confirmation requires manual review')
  }
  if (previous && previous.signature !== signature) return null
  const attempt = previous || {
    signature, checkout_key: crypto.randomUUID(), checkout_context: crypto.randomUUID(),
    eventId: 'submit-order-' + crypto.randomUUID(),
  }
  storage.setItem(slot, JSON.stringify(attempt))
  return attempt
}

export function finishAttempt(key, storage = sessionStorage) {
  if (JSON.parse(storage.getItem(slot) || 'null')?.checkout_key === key) storage.removeItem(slot)
}
