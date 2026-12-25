import { test } from 'node:test'
import assert from 'node:assert/strict'
import { cartKey, jacketLine, orderOptions, inUnit, rowLabel } from '../src/lib/jacket.js'
import { checkoutAttempt } from '../src/lib/checkoutAttempt.js'

const row = { id: 4, size: 'XL', sku: 'FIX-XL', color: 'Black', color_ar: 'أسود', price: 30 }
test('separate sizes, legacy cart keys, Arabic selection and cm/in conversion', () => {
  assert.equal(cartKey({ id: 1, colorName: 'Black' }), '1-Black')
  const first = jacketLine(row, {})
  const second = jacketLine({ ...row, id: 5, size: 'M' }, {})
  assert.notEqual(cartKey(first), cartKey(second))
  assert.equal(rowLabel(row,true), 'أسود · XL · FIX-XL')
  assert.equal(inUnit(101.6,'in'), 40)
  assert.equal(inUnit(101.6,'cm'), 101.6)
  assert.deepEqual(orderOptions(first), { variant_id: 4, quoted_price: 30 })
  assert.deepEqual(orderOptions({ id: 23 }), {})
})
test('custom tailoring remains separate, private and part of the retry fingerprint',async () => {
  const make = () => jacketLine({ ...row, size: 'Custom Size' }, { limits: [] })
  const line = make()
  assert.notEqual(cartKey(line), cartKey(make()))
  const storage = new Map()
  const store = { setItem: storage.set.bind(storage), getItem: storage.get.bind(storage) }
  const request = chest => ({ items: [orderOptions(line, { unit: 'cm', chest, notes: 'private fixture' })] })
  const original = await checkoutAttempt(request(95), store)
  assert.deepEqual(await checkoutAttempt(request(95), store), original)
  assert.equal(await checkoutAttempt(request(96), store), null)
  assert.ok(!JSON.stringify([line, ...storage.values()]).includes('private fixture'))
})
