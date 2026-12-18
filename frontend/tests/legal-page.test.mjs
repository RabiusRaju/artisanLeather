import test from 'node:test'
import assert from 'node:assert/strict'
import { localizeLegalSections, tokenizeLegalText } from '../src/lib/legalPage.js'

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

test('tokenizes validated HTTPS links while preserving punctuation and surrounding text', () => {
  assert.deepEqual(
    tokenizeLegalText('Read https://developers.google.com/terms/api-services-user-data-policy.'),
    [
      { type: 'text', value: 'Read ' },
      {
        type: 'link',
        value: 'https://developers.google.com/terms/api-services-user-data-policy',
        href: 'https://developers.google.com/terms/api-services-user-data-policy',
      },
      { type: 'text', value: '.' },
    ],
  )
})

test('does not link unsafe, non-HTTPS, credentialed, or malformed URLs', () => {
  assert.deepEqual(tokenizeLegalText('javascript:alert(1) http://example.com'), [
    { type: 'text', value: 'javascript:alert(1) http://example.com' },
  ])

  assert.deepEqual(tokenizeLegalText('https://user:password@example.com/private'), [
    { type: 'text', value: 'https://user:password@example.com/private' },
  ])

  assert.deepEqual(tokenizeLegalText('https://'), [
    { type: 'text', value: 'https://' },
  ])
})

test('preserves multilingual text around safe links', () => {
  const tokens = tokenizeLegalText('السياسة: https://developers.google.com/terms/api-services-user-data-policy')

  assert.equal(tokens[0].value, 'السياسة: ')
  assert.equal(tokens[1].type, 'link')
})
