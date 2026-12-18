import test from 'node:test'
import assert from 'node:assert/strict'
import { localizeLegalSections } from '../src/lib/legalPage.js'

const sections = [{
  heading: 'Delivery',
  heading_ar: 'التوصيل',
  body: 'Delivery details',
  body_ar: 'تفاصيل التوصيل',
}]

test('localizes legal sections in English and Arabic', () => {
  assert.deepEqual(localizeLegalSections(sections, false), [{ heading: 'Delivery', body: 'Delivery details' }])
  assert.deepEqual(localizeLegalSections(sections, true), [{ heading: 'التوصيل', body: 'تفاصيل التوصيل' }])
})

test('keeps English content for supported languages without legal translations', () => {
  assert.deepEqual(localizeLegalSections(sections, false), [{ heading: 'Delivery', body: 'Delivery details' }])
})

test('handles nullable or malformed API fields without crashing React', () => {
  assert.deepEqual(localizeLegalSections(null, false), [])
  assert.deepEqual(localizeLegalSections({ heading: 'Invalid container' }, false), [])
  assert.deepEqual(localizeLegalSections([null, { heading: null, body: 7 }], false), [{ heading: '', body: '7' }])
})
