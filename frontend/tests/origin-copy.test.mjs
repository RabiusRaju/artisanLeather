import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import test from 'node:test'

const english = JSON.parse(readFileSync(new URL('../src/i18n/locales/en.json', import.meta.url)))
const arabic = JSON.parse(readFileSync(new URL('../src/i18n/locales/ar.json', import.meta.url)))

test('footer identifies Oman as the business base without claiming Oman manufacture', () => {
  assert.equal(
    english.footer.tagline,
    'Premium genuine leather goods. Carefully selected for quality and timeless design. Based in Oman.',
  )
  assert.equal(
    arabic.footer.tagline,
    'منتجات فاخرة من الجلد الطبيعي، مختارة بعناية لجودتها وتصميمها الخالد. علامة تجارية مقرها عُمان.',
  )

  const publicCopy = JSON.stringify({ english, arabic }).toLowerCase()
  for (const inaccurateClaim of [
    'made in oman',
    'handmade in oman',
    'crafted in oman',
    'made in muscat',
    'صُنعت في عُمان',
    'مصنوعة يدوياً في مسقط',
  ]) {
    assert.equal(publicCopy.includes(inaccurateClaim.toLowerCase()), false)
  }
})
