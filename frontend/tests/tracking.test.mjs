import test from 'node:test'
import assert from 'node:assert/strict'
import {
  clearTrackingQueues,
  flushTrackingQueues,
  trackAddToCart,
  trackInitiateCheckout,
  trackPageView,
  trackPreorderRequest,
  trackProductEnquiry,
  trackPurchase,
  trackWhatsAppClick,
} from '../src/lib/tracking.js'
import { metaTestSessionHeaders } from '../src/services/api.js'

function createStorage(initial = {}) {
  const values = new Map(Object.entries(initial))
  return {
    getItem: (key) => values.get(key) ?? null,
    setItem: (key, value) => values.set(key, String(value)),
    removeItem: (key) => values.delete(key),
  }
}

function installWindow({ consent = true, ready = true } = {}) {
  const googleCalls = []
  const metaCalls = []
  global.window = {
    location: { href: 'https://artisanleatherom.com/product/example' },
    localStorage: createStorage(consent ? { al_cookie_consent: 'accepted' } : {}),
    sessionStorage: createStorage(),
  }
  if (ready) {
    window.gtag = (...args) => googleCalls.push(args)
    window.fbq = (...args) => metaCalls.push(args)
  }
  return { googleCalls, metaCalls }
}

test.afterEach(() => {
  clearTrackingQueues()
  delete global.window
})

test('does not send or queue analytics without consent', () => {
  const { googleCalls, metaCalls } = installWindow({ consent: false })
  trackAddToCart({ id: 5, name: 'Wallet', price: 20, quantity: 1 })
  assert.equal(googleCalls.length, 0)
  assert.equal(metaCalls.length, 0)
})

test('adds a Meta test-session header only when entered for the current browser tab', () => {
  installWindow()
  assert.deepEqual(metaTestSessionHeaders(), {})

  window.sessionStorage.setItem('al_meta_test_session', 'temporary-staging-token')
  assert.deepEqual(metaTestSessionHeaders(), { 'X-Meta-Test-Session': 'temporary-staging-token' })
})

test('tracks a new action after consent changes from declined to accepted', () => {
  const { googleCalls, metaCalls } = installWindow({ consent: false })
  const item = { id: 5, name: 'Wallet', price: 20, quantity: 1 }
  assert.equal(trackAddToCart(item), false)
  window.localStorage.setItem('al_cookie_consent', 'accepted')
  assert.equal(trackAddToCart(item), true)
  assert.equal(googleCalls.filter((call) => call[1] === 'add_to_cart').length, 1)
  assert.equal(metaCalls.filter((call) => call[1] === 'AddToCart').length, 1)
})

test('queues early events and flushes them after integrations initialize', () => {
  installWindow({ ready: false })
  trackAddToCart({ id: 5, name: 'Wallet', price: 20, quantity: 2 })
  const googleCalls = []
  const metaCalls = []
  window.gtag = (...args) => googleCalls.push(args)
  window.fbq = (...args) => metaCalls.push(args)
  flushTrackingQueues()

  assert.equal(googleCalls[0][1], 'add_to_cart')
  assert.equal(metaCalls[0][1], 'AddToCart')
  assert.deepEqual(metaCalls[0][2].content_ids, ['5'])
  assert.equal(metaCalls[0][2].contents[0].quantity, 2)
})

test('uses the selected ISO currency and converted value', () => {
  const { googleCalls, metaCalls } = installWindow()
  trackAddToCart({ id: 8, name: 'Bag', price: 50, quantity: 1 }, 'AED', 500)

  assert.equal(googleCalls[0][2].currency, 'AED')
  assert.equal(googleCalls[0][2].value, 500)
  assert.equal(metaCalls[0][2].currency, 'AED')
  assert.equal(metaCalls[0][2].value, 500)
  assert.match(metaCalls[0][3].eventID, /^add-to-cart-/)
})

test('rejects failed add-to-cart inputs without dispatching events', () => {
  const { googleCalls, metaCalls } = installWindow()
  assert.equal(trackAddToCart({ id: null, name: 'Invalid', price: 20, quantity: 1 }), false)
  assert.equal(trackAddToCart({ id: 5, name: 'Invalid', price: 20, quantity: 0 }), false)
  assert.equal(googleCalls.length, 0)
  assert.equal(metaCalls.length, 0)
})

test('tracks legitimate repeated cart additions with unique event IDs', () => {
  const { googleCalls, metaCalls } = installWindow()
  const item = { id: 5, name: 'Wallet', price: 20, quantity: 1 }
  assert.equal(trackAddToCart(item), true)
  assert.equal(trackAddToCart(item), true)
  assert.equal(googleCalls.filter((call) => call[1] === 'add_to_cart').length, 2)
  assert.equal(metaCalls.filter((call) => call[1] === 'AddToCart').length, 2)
  assert.notEqual(metaCalls[0][3].eventID, metaCalls[1][3].eventID)
})

test('tracks one checkout attempt and permits a new legitimate attempt', () => {
  const { googleCalls, metaCalls } = installWindow()
  const checkout = { value: 40, currency: 'OMR', items: [{ id: 5, name: 'Wallet', price: 20, quantity: 2 }] }

  assert.equal(trackInitiateCheckout({ ...checkout, eventId: 'checkout-attempt-1' }), true)
  assert.equal(trackInitiateCheckout({ ...checkout, eventId: 'checkout-attempt-1' }), false)
  assert.equal(trackInitiateCheckout({ ...checkout, eventId: 'checkout-attempt-2' }), true)
  assert.equal(googleCalls.filter((call) => call[1] === 'begin_checkout').length, 2)
  assert.equal(metaCalls.filter((call) => call[1] === 'InitiateCheckout').length, 2)
  assert.equal(metaCalls[0][3].eventID, 'checkout-attempt-1')
  assert.equal(metaCalls[0][2].num_items, 2)
})

test('does not track checkout for an empty or invalid cart', () => {
  const { googleCalls, metaCalls } = installWindow()
  assert.equal(trackInitiateCheckout({ value: 0, items: [], eventId: 'empty' }), false)
  assert.equal(trackInitiateCheckout({ value: 20, items: [{ id: 5, quantity: 0 }], eventId: 'invalid' }), false)
  assert.equal(googleCalls.length, 0)
  assert.equal(metaCalls.length, 0)
})

test('deduplicates page views caused by immediate remounts', () => {
  const { googleCalls, metaCalls } = installWindow()
  trackPageView('/collections', 'Collections')
  trackPageView('/collections', 'Collections')
  assert.equal(googleCalls.filter((call) => call[1] === 'page_view').length, 1)
  assert.equal(metaCalls.filter((call) => call[1] === 'PageView').length, 1)
})

test('keeps purchase disabled without a confirmed-revenue signal', () => {
  const { googleCalls, metaCalls } = installWindow()
  const purchase = { orderId: 'AL-2026-12345', eventId: 'purchase-AL-2026-12345', value: 20, currency: 'OMR', items: [] }
  assert.equal(trackPurchase(purchase), false)
  assert.equal(googleCalls.length, 0)
  assert.equal(metaCalls.length, 0)
})

test('persists confirmed purchase idempotency by transaction ID', () => {
  const { googleCalls, metaCalls } = installWindow()
  const purchase = {
    orderId: 'AL-2026-12345',
    eventId: 'purchase-AL-2026-12345',
    confirmedRevenue: true,
    value: 20,
    currency: 'OMR',
    items: [{ id: 5, name: 'Wallet', price: 20 }],
  }
  assert.equal(trackPurchase(purchase), true)
  assert.equal(trackPurchase(purchase), false)
  assert.equal(googleCalls.length, 1)
  assert.equal(metaCalls.length, 1)
  assert.equal(metaCalls[0][3].eventID, 'purchase-AL-2026-12345')
})

test('preserves dev conversion events without customer personal data', () => {
  const { googleCalls, metaCalls } = installWindow()
  trackProductEnquiry({ productId: 7, productName: 'Wallet', source: 'primary_cta' })
  trackWhatsAppClick('cart_order', { cart_value: 20, item_count: 1 })
  trackPreorderRequest({ orderId: 'AL-2', value: 30, items: [{ id: 8, name: 'Bag', price: 30 }] })

  assert.deepEqual(googleCalls.map((call) => call[1]), ['product_enquiry', 'whatsapp_click', 'preorder_request'])
  assert.deepEqual(metaCalls.map((call) => call[1]), ['ProductEnquiry', 'Contact', 'Lead'])
  assert.equal(JSON.stringify({ googleCalls, metaCalls }).includes('email'), false)
  assert.equal(JSON.stringify({ googleCalls, metaCalls }).includes('phone'), false)
})
