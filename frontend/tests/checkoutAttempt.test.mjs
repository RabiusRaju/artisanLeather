import test from 'node:test'
import assert from 'node:assert/strict'
import { checkoutAttempt, finishAttempt } from '../src/lib/checkoutAttempt.js'

test('pending retry survives refresh without storing personal details or rotating event IDs', async () => {
  const memory = new Map()
  const store = { getItem: k => memory.get(k), setItem: (k,v) => memory.set(k,v), removeItem: k => memory.delete(k) }
  const order = { address: 'private address', items: [{ quantity: 2 }] }
  const first = await checkoutAttempt(order, store)
  assert.deepEqual(await checkoutAttempt({ items: order.items, address: order.address }, store), first)
  assert.ok(!JSON.stringify([...memory.values()]).includes(order.address))
  assert.deepEqual(await checkoutAttempt({ ...order, utm_source: 'other', meta_tracking: {} }, store), first)
  assert.equal(await checkoutAttempt({ ...order, address: 'changed' }, store), null)
  finishAttempt(first.checkout_key, store)
  assert.notEqual((await checkoutAttempt(order, store)).checkout_key, first.checkout_key)
})
