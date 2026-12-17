import test from 'node:test'
import assert from 'node:assert/strict'
import { ecommerceItems, trackPreorderRequest, trackProductEnquiry, trackSubmitOrder, trackWhatsAppClick } from '../src/lib/tracking.js'

test('standardizes GA4 ecommerce items', () => {
  assert.deepEqual(ecommerceItems([{ id: 7, name: 'Wallet', price: '20.000', quantity: 2 }]), [{
    item_id: '7', item_name: 'Wallet', price: 20, quantity: 2,
  }])
})

test('emits conversion events without personal customer data', () => {
  const pushed = []
  global.window = {
    dataLayer: pushed,
    gtag: (...args) => pushed.push(args),
    fbq: (...args) => pushed.push(args),
  }

  trackProductEnquiry({ productId: 7, productName: 'Wallet', source: 'primary_cta' })
  trackWhatsAppClick('footer')
  trackSubmitOrder({ orderId: 'AL-1', value: 20, paymentMethod: 'cod', items: [{ id: 7, name: 'Wallet', price: 20 }] })
  trackPreorderRequest({ orderId: 'AL-2', value: 30, items: [{ id: 8, name: 'Bag', price: 30 }] })

  const events = pushed.filter((entry) => entry?.event).map((entry) => entry.event)
  assert.deepEqual(events, ['product_enquiry', 'whatsapp_click', 'submit_order', 'preorder_request'])
  assert.equal(JSON.stringify(pushed).includes('email'), false)
  assert.equal(JSON.stringify(pushed).includes('phone'), false)
  delete global.window
})
