import test from 'node:test'
import assert from 'node:assert/strict'
import { recoverLazyImport } from '../src/lib/lazyImportRecovery.js'

function fakeBrowser() {
  const values = new Map()
  return {
    reloads: 0,
    sessionStorage: {
      getItem: key => values.get(key) ?? null,
      setItem: (key, value) => values.set(key, value),
      removeItem: key => values.delete(key),
    },
    location: {
      reload() {
        browser.reloads += 1
      },
    },
  }
}

let browser

test('returns a successfully loaded lazy module', async () => {
  browser = fakeBrowser()
  const module = { default: () => null }

  assert.equal(await recoverLazyImport(() => Promise.resolve(module), 'privacy', browser), module)
  assert.equal(browser.reloads, 0)
})

test('reloads once when a deployed lazy chunk is no longer available', async () => {
  browser = fakeBrowser()
  const pending = recoverLazyImport(
    () => Promise.reject(new TypeError('Failed to fetch dynamically imported module')),
    'privacy',
    browser,
  )

  await new Promise(resolve => setImmediate(resolve))
  assert.equal(browser.reloads, 1)
  assert.equal(browser.sessionStorage.getItem('al_lazy_reload_privacy'), '1')
  assert.equal(await Promise.race([pending.then(() => 'resolved'), Promise.resolve('pending')]), 'pending')
})

test('does not loop when the same chunk still fails after reload', async () => {
  browser = fakeBrowser()
  browser.sessionStorage.setItem('al_lazy_reload_terms', '1')
  const error = new TypeError('Failed to fetch dynamically imported module')

  await assert.rejects(recoverLazyImport(() => Promise.reject(error), 'terms', browser), error)
  assert.equal(browser.reloads, 0)
  assert.equal(browser.sessionStorage.getItem('al_lazy_reload_terms'), null)
})

test('does not reload for application errors', async () => {
  browser = fakeBrowser()
  const error = new Error('Unexpected application failure')

  await assert.rejects(recoverLazyImport(() => Promise.reject(error), 'returns', browser), error)
  assert.equal(browser.reloads, 0)
})
