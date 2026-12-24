import { sendMetaConversion } from '../services/api.js'

const CONSENT_KEY = 'al_cookie_consent'
const DEFAULT_CURRENCY = 'OMR'
const pendingGoogleEvents = []
const pendingMetaEvents = []
const recentEvents = new Map()
const checkoutAttemptIds = new Set()
let eventSequence = 0
const NAMED_PAGES = [
  { match: (path) => path === '/', key: 'homepage' },
  { match: (path) => path === '/blog', key: 'journal' },
  { match: (path) => path === '/about', key: 'our_story' },
  { match: (path) => path === '/contact', key: 'contact' },
  { match: (path) => path === '/privacy', key: 'privacy_policy' },
  { match: (path) => path === '/terms', key: 'terms_of_condition' },
  { match: (path) => path.startsWith('/collections'), key: 'collections' },
]

function hasAnalyticsConsent() {
  return typeof window !== 'undefined' && window.localStorage?.getItem(CONSENT_KEY) === 'accepted'
}

function normalizeCurrency(currency) {
  const code = String(currency || DEFAULT_CURRENCY).trim().toUpperCase()
  return /^[A-Z]{3}$/.test(code) ? code : DEFAULT_CURRENCY
}

function normalizedItem(item, quantity = item?.quantity ?? 1) {
  const numericQuantity = Number(quantity)
  return {
    item_id: String(item?.id ?? item?.product_id ?? ''),
    item_name: item?.name ?? item?.product_name ?? '',
    item_category: item?.category?.name ?? item?.category ?? '',
    price: Number.parseFloat(item?.price ?? item?.unit_price ?? 0) || 0,
    quantity: Number.isFinite(numericQuantity) && numericQuantity > 0 ? numericQuantity : 0,
  }
}

export function ecommerceItems(items = []) {
  return items.map((item) => normalizedItem(item))
}

function metaContents(items) {
  return items.map((item) => ({ id: item.item_id, quantity: item.quantity, item_price: item.price }))
}

export function createTrackingEventId(prefix = 'event') {
  const randomId = globalThis.crypto?.randomUUID?.()
  if (randomId) return `${prefix}-${randomId}`
  eventSequence += 1
  return `${prefix}-${Date.now()}-${eventSequence}`
}

function isRecent(key, duration = 1000) {
  const now = Date.now()
  const previous = recentEvents.get(key)
  recentEvents.set(key, now)
  return previous && now - previous < duration
}

function toPascalCase(value) {
  return value.split('_').map((word) => word.charAt(0).toUpperCase() + word.slice(1)).join('')
}

function sendGoogle(event, params) {
  if (!hasAnalyticsConsent()) return
  if (typeof window.gtag === 'function') window.gtag('event', event, params)
  else pendingGoogleEvents.push([event, params])
}

function sendMeta(method, event, params, options) {
  if (!hasAnalyticsConsent()) return
  if (typeof window.fbq === 'function') window.fbq(method, event, params, options)
  else pendingMetaEvents.push([method, event, params, options])
}

function readCookie(name) {
  if (typeof document === 'undefined') return null
  const prefix = `${encodeURIComponent(name)}=`
  const value = document.cookie.split(';').map((part) => part.trim()).find((part) => part.startsWith(prefix))
  return value ? decodeURIComponent(value.slice(prefix.length)) : null
}

function sendMetaServer(eventName, eventId, customData = null) {
  if (!hasAnalyticsConsent() || typeof window === 'undefined') return
  sendMetaConversion({
    consent: true,
    event_name: eventName,
    event_id: eventId,
    event_source_url: window.location.href,
    fbp: readCookie('_fbp'),
    fbc: readCookie('_fbc'),
    custom_data: customData,
  }).catch(() => {})
}

export function createMetaOrderTracking(eventId = createTrackingEventId('submit-order')) {
  if (!hasAnalyticsConsent() || typeof window === 'undefined') return null
  return {
    consent: true,
    event_id: eventId,
    event_source_url: window.location.href,
    fbp: readCookie('_fbp'),
    fbc: readCookie('_fbc'),
  }
}

export function flushTrackingQueues() {
  if (!hasAnalyticsConsent()) return
  if (typeof window.gtag === 'function') {
    pendingGoogleEvents.splice(0).forEach(([event, params]) => window.gtag('event', event, params))
  }
  if (typeof window.fbq === 'function') {
    pendingMetaEvents.splice(0).forEach((args) => window.fbq(...args))
  }
}

export function clearTrackingQueues() {
  pendingGoogleEvents.length = 0
  pendingMetaEvents.length = 0
}

export function trackPageView(pathname, title) {
  if (isRecent(`page_view:${pathname}`, 500)) return
  const params = {
    page_path: pathname,
    page_location: typeof window !== 'undefined' ? window.location.href : pathname,
    page_title: title,
  }
  sendGoogle('page_view', params)
  const eventId = createTrackingEventId('page-view')
  sendMeta('track', 'PageView', {}, { eventID: eventId })
  sendMetaServer('PageView', eventId)

  const namedPage = NAMED_PAGES.find((page) => page.match(pathname))
  if (namedPage) {
    sendGoogle(`page_view_${namedPage.key}`, params)
    sendMeta('trackCustom', `PageView${toPascalCase(namedPage.key)}`, { page_path: pathname })
  }
}

export function trackViewItemList({ items = [], listId = 'collections', listName = 'Collections' }) {
  const normalized = items.map((item) => normalizedItem(item))
  if (!normalized.length || isRecent(`view_item_list:${listId}:${normalized.map((item) => item.item_id).join(',')}`)) return
  sendGoogle('view_item_list', { item_list_id: listId, item_list_name: listName, items: normalized })
  sendMeta('trackCustom', 'ViewCategory', {
    content_name: listName,
    content_category: listId,
    content_ids: normalized.map((item) => item.item_id),
    contents: metaContents(normalized),
    content_type: 'product',
  })
}

export function trackViewContent(product, currency = DEFAULT_CURRENCY, convertedPrice) {
  const item = normalizedItem(product)
  if (!item.item_id || isRecent(`view_item:${item.item_id}`)) return
  const code = normalizeCurrency(currency)
  const trackedItem = { ...item, price: Number.parseFloat(convertedPrice ?? item.price) || 0 }
  const eventId = createTrackingEventId('view-content')
  const metaData = {
    content_name: trackedItem.item_name,
    content_category: trackedItem.item_category,
    content_ids: [trackedItem.item_id],
    contents: metaContents([trackedItem]),
    content_type: 'product',
    value: trackedItem.price,
    currency: code,
  }
  sendMeta('track', 'ViewContent', metaData, { eventID: eventId })
  sendMetaServer('ViewContent', eventId, metaData)
  sendGoogle('view_item', { currency: code, value: trackedItem.price, items: [trackedItem] })
}

export function trackAddToCart(item, currency = DEFAULT_CURRENCY, convertedUnitPrice) {
  if (!hasAnalyticsConsent()) return false
  const quantity = Number(item?.quantity ?? 1)
  if ((item?.id ?? item?.product_id) == null || !Number.isFinite(quantity) || quantity <= 0) return false
  const normalized = normalizedItem(item)
  const code = normalizeCurrency(currency)
  const trackedItem = { ...normalized, price: Number.parseFloat(convertedUnitPrice ?? normalized.price) || 0 }
  const value = trackedItem.price * trackedItem.quantity
  const eventId = createTrackingEventId('add-to-cart')
  sendMeta('track', 'AddToCart', {
    content_name: trackedItem.item_name,
    content_category: trackedItem.item_category,
    content_ids: [trackedItem.item_id],
    contents: metaContents([trackedItem]),
    content_type: 'product',
    value,
    currency: code,
  }, { eventID: eventId })
  sendMetaServer('AddToCart', eventId, {
    content_name: trackedItem.item_name,
    content_category: trackedItem.item_category,
    content_ids: [trackedItem.item_id],
    contents: metaContents([trackedItem]),
    content_type: 'product',
    value,
    currency: code,
  })
  sendGoogle('add_to_cart', { currency: code, value, items: [trackedItem] })
  return true
}

export function trackRemoveFromCart(item, currency = DEFAULT_CURRENCY, convertedUnitPrice) {
  const normalized = normalizedItem(item)
  const code = normalizeCurrency(currency)
  const trackedItem = { ...normalized, price: Number.parseFloat(convertedUnitPrice ?? normalized.price) || 0 }
  const value = trackedItem.price * trackedItem.quantity
  sendMeta('trackCustom', 'RemoveFromCart', {
    content_name: trackedItem.item_name,
    content_ids: [trackedItem.item_id],
    contents: metaContents([trackedItem]),
    content_type: 'product',
    value,
    currency: code,
  })
  sendGoogle('remove_from_cart', { currency: code, value, items: [trackedItem] })
}

export function trackViewCart({ items = [], value = 0, currency = DEFAULT_CURRENCY }) {
  const normalized = items.map((item) => normalizedItem(item))
  if (!normalized.length || isRecent(`view_cart:${normalized.map((item) => `${item.item_id}:${item.quantity}`).join(',')}`)) return
  const code = normalizeCurrency(currency)
  sendGoogle('view_cart', { currency: code, value, items: normalized })
  sendMeta('trackCustom', 'ViewCart', {
    content_ids: normalized.map((item) => item.item_id),
    contents: metaContents(normalized),
    content_type: 'product',
    value,
    currency: code,
  })
}

export function trackAddToWishlist(product, currency = DEFAULT_CURRENCY, convertedPrice) {
  const item = normalizedItem(product)
  const code = normalizeCurrency(currency)
  const trackedItem = { ...item, price: Number.parseFloat(convertedPrice ?? item.price) || 0 }
  const eventId = createTrackingEventId('add-to-wishlist')
  const metaData = {
    content_name: trackedItem.item_name,
    content_ids: [trackedItem.item_id],
    contents: metaContents([trackedItem]),
    content_type: 'product',
    value: trackedItem.price,
    currency: code,
  }
  sendMeta('track', 'AddToWishlist', metaData, { eventID: eventId })
  sendMetaServer('AddToWishlist', eventId, metaData)
  sendGoogle('add_to_wishlist', { currency: code, value: trackedItem.price, items: [trackedItem] })
}

export function trackInitiateCheckout({ value, items = [], currency = DEFAULT_CURRENCY, eventId }) {
  if (!hasAnalyticsConsent()) return false
  const normalized = items.map((item) => normalizedItem(item))
  if (!normalized.length || normalized.some((item) => !item.item_id || item.quantity <= 0)) return false
  const attemptId = eventId || createTrackingEventId('checkout')
  if (checkoutAttemptIds.has(attemptId)) return false
  checkoutAttemptIds.add(attemptId)
  const code = normalizeCurrency(currency)
  const numericValue = Number.parseFloat(value) || 0
  sendMeta('track', 'InitiateCheckout', {
    value: numericValue,
    currency: code,
    num_items: normalized.reduce((sum, item) => sum + item.quantity, 0),
    content_ids: normalized.map((item) => item.item_id),
    contents: metaContents(normalized),
    content_type: 'product',
  }, { eventID: attemptId })
  sendMetaServer('InitiateCheckout', attemptId, {
    value: numericValue,
    currency: code,
    num_items: normalized.reduce((sum, item) => sum + item.quantity, 0),
    content_ids: normalized.map((item) => item.item_id),
    contents: metaContents(normalized),
    content_type: 'product',
  })
  sendGoogle('begin_checkout', { currency: code, value: numericValue, items: normalized })
  return true
}

export function trackAddPaymentInfo({ paymentType, value, items = [], currency = DEFAULT_CURRENCY }) {
  const normalized = items.map((item) => normalizedItem(item))
  const code = normalizeCurrency(currency)
  const numericValue = Number.parseFloat(value) || 0
  sendGoogle('add_payment_info', { currency: code, value: numericValue, payment_type: paymentType, items: normalized })
  const eventId = createTrackingEventId('add-payment-info')
  const metaData = {
    content_category: paymentType,
    content_ids: normalized.map((item) => item.item_id),
    contents: metaContents(normalized),
    content_type: 'product',
    value: numericValue,
    currency: code,
  }
  sendMeta('track', 'AddPaymentInfo', metaData, { eventID: eventId })
  sendMetaServer('AddPaymentInfo', eventId, metaData)
}

export function trackOrderSubmitted({ orderId, value, items = [], currency = DEFAULT_CURRENCY, paymentType, eventId }) {
  const normalized = items.map((item) => normalizedItem(item))
  const code = normalizeCurrency(currency)
  const numericValue = Number.parseFloat(value) || 0
  sendGoogle('submit_order', {
    transaction_id: String(orderId), currency: code, value: numericValue, payment_type: paymentType, items: normalized,
  })
  sendMeta('trackCustom', 'SubmitOrder', {
    order_id: String(orderId),
    content_ids: normalized.map((item) => item.item_id),
    contents: metaContents(normalized),
    content_type: 'product',
    value: numericValue,
    currency: code,
  }, { eventID: eventId || `submit-order-${orderId}` })
}

export function trackSubmitOrder({ orderId, value, items = [], currency = DEFAULT_CURRENCY, paymentMethod }) {
  trackOrderSubmitted({ orderId, value, items, currency, paymentType: paymentMethod })
}

export function trackPreorderRequest({ orderId, value, items = [], currency = DEFAULT_CURRENCY }) {
  const normalized = items.map((item) => normalizedItem(item))
  const code = normalizeCurrency(currency)
  const numericValue = Number.parseFloat(value) || 0
  sendGoogle('preorder_request', {
    transaction_id: String(orderId), currency: code, value: numericValue, items: normalized,
  })
  sendMeta('track', 'Lead', { content_name: 'preorder_request', value: numericValue, currency: code })
}

export function trackProductEnquiry({ productId, productName, source }) {
  const params = { item_id: String(productId), item_name: productName, enquiry_source: source }
  sendGoogle('product_enquiry', params)
  sendMeta('trackCustom', 'ProductEnquiry', params)
}

export function trackPurchase({ orderId, value, items = [], currency = DEFAULT_CURRENCY, eventId, confirmedRevenue = false }) {
  if (!confirmedRevenue || !orderId || !eventId || typeof window === 'undefined') return false
  const guardKey = `al_tracked_purchase_${orderId}`
  if (window.localStorage?.getItem(guardKey)) return false
  const normalized = items.map((item) => normalizedItem(item))
  const code = normalizeCurrency(currency)
  const numericValue = Number.parseFloat(value) || 0
  window.localStorage?.setItem(guardKey, '1')
  sendMeta('track', 'Purchase', {
    order_id: String(orderId), value: numericValue, currency: code, content_type: 'product',
    content_ids: normalized.map((item) => item.item_id), contents: metaContents(normalized),
  }, { eventID: eventId })
  sendGoogle('purchase', { transaction_id: String(orderId), currency: code, value: numericValue, items: normalized })
  return true
}

export function trackSearch(searchTerm) {
  const term = String(searchTerm || '').trim()
  if (!term) return
  sendGoogle('search', { search_term: term })
  sendMeta('track', 'Search', { search_string: term })
}

export function trackWhatsAppClick(source, context = null) {
  const params = {
    contact_method: 'whatsapp',
    link_source: source,
    ...(context?.id ? { item_id: String(context.id), item_name: context.name } : (context || {})),
  }
  sendGoogle('whatsapp_click', params)
  const eventId = createTrackingEventId('contact')
  sendMeta('track', 'Contact', params, { eventID: eventId })
  sendMetaServer('Contact', eventId, { content_name: source })
}

export function trackLead(source) {
  sendGoogle('generate_lead', { lead_source: source })
  sendMeta('track', 'Lead', { content_name: source })
}

export function trackShare(method, contentName) {
  sendGoogle('share', { method, content_type: 'article', item_id: contentName })
}
