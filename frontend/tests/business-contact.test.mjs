import assert from 'node:assert/strict'
import { readFile } from 'node:fs/promises'
import test from 'node:test'

import {
  DEFAULT_BUSINESS_PHONE,
  DEFAULT_WHATSAPP_NUMBER,
  normalizePhoneNumber,
} from '../src/lib/contact.js'

const runtimeFiles = [
  'src/components/Footer.jsx',
  'src/components/WhatsAppButton.jsx',
  'src/pages/CartPage.jsx',
  'src/pages/CheckoutPage.jsx',
  'src/pages/Contact.jsx',
  'src/pages/Home.jsx',
  'src/pages/OrderConfirmation.jsx',
  'src/pages/ProductPage.jsx',
  'src/pages/ReturnPolicyPage.jsx',
  'src/pages/TrackOrderPage.jsx',
]

test('business contact defaults use the approved Oman number', () => {
  assert.equal(DEFAULT_BUSINESS_PHONE, '+968 77057472')
  assert.equal(DEFAULT_WHATSAPP_NUMBER, '96877057472')
  assert.equal(normalizePhoneNumber(DEFAULT_BUSINESS_PHONE), DEFAULT_WHATSAPP_NUMBER)
})

test('active storefront contact paths contain no obsolete or placeholder number', async () => {
  const sources = await Promise.all(
    runtimeFiles.map((file) => readFile(new URL(`../${file}`, import.meta.url), 'utf8')),
  )
  const combined = sources.join('\n')

  assert.doesNotMatch(combined, /96892408246|\+968 92408246/)
  assert.doesNotMatch(combined, /96812345678|\+968 1234 5678/)
})
