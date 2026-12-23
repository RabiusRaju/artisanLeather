import assert from 'node:assert/strict'
import test from 'node:test'
import { normalizeArticleHeadings } from '../src/utils/articleHeadings.js'

test('normalizes article body h1 elements without changing lower headings', () => {
  assert.equal(
    normalizeArticleHeadings('<h1 class="lead">Title</h1><h2>Section</h2>'),
    '<h2 class="lead">Title</h2><h2>Section</h2>',
  )
})
