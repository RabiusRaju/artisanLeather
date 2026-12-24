import assert from 'node:assert/strict'
import test from 'node:test'
import { normalizeArticleHeadings } from '../src/utils/articleHeadings.js'

test('repairs only the two affected article translations', () => {
  const faq = 'frequently-asked-questions-about-leather-wallets'
  const hardware = 'how-to-choose-the-best-hardware-for-leather-bags'
  const html = '<h3 class="a">Introduction</h3><h3>سؤال</h3>'
  assert.equal(normalizeArticleHeadings(html, hardware, 'en'), '<h2 class="a">Introduction</h2><h3>سؤال</h3>')
  assert.equal(normalizeArticleHeadings(html, faq, 'ar'), '<h2 class="a">Introduction</h2><h2>سؤال</h2>')
  assert.equal(normalizeArticleHeadings(html, faq, 'en'), html)
  assert.equal(normalizeArticleHeadings('<h2>A</h2>'+html, faq, 'ar'), '<h2>A</h2>'+html)
})

test('normalizes article body h1 elements without changing lower headings', () => {
  assert.equal(
    normalizeArticleHeadings('<h1 class="lead">Title</h1><h2>Section</h2>'),
    '<h2 class="lead">Title</h2><h2>Section</h2>',
  )
})
