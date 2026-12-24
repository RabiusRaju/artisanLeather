import assert from 'node:assert/strict'
import test from 'node:test'

import { getLocalizedSeoUrls } from '../src/utils/seoUrls.js'

test('English and lang=en use the language-neutral canonical', () => {
  assert.deepEqual(getLocalizedSeoUrls('/product/example?lang=en', 'en'), {
    canonical: 'https://artisanleatherom.com/product/example',
    english: 'https://artisanleatherom.com/product/example',
    arabic: 'https://artisanleatherom.com/product/example?lang=ar',
  })
})

test('Arabic uses a self-referencing canonical and reciprocal alternates', () => {
  assert.deepEqual(getLocalizedSeoUrls('/blog/example', 'ar'), {
    canonical: 'https://artisanleatherom.com/blog/example?lang=ar',
    english: 'https://artisanleatherom.com/blog/example',
    arabic: 'https://artisanleatherom.com/blog/example?lang=ar',
  })
})

test('Existing non-language query parameters are preserved', () => {
  assert.deepEqual(getLocalizedSeoUrls('/collections?brand=example', 'ar'), {
    canonical: 'https://artisanleatherom.com/collections?brand=example&lang=ar',
    english: 'https://artisanleatherom.com/collections?brand=example',
    arabic: 'https://artisanleatherom.com/collections?brand=example&lang=ar',
  })
})
