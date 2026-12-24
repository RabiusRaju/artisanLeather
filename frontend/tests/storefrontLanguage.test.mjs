import test from 'node:test'
import assert from 'node:assert/strict'
import { storefrontLanguage } from '../src/i18n/storefrontLanguage.js'

test('public language selection defaults to English except for Arabic locales', () => {
  for (const value of [undefined, '', 'en', 'fr', 'arbitrary', 'bn']) {
    assert.equal(storefrontLanguage(value), 'en')
  }
  for (const value of ['ar', 'ar-OM', 'ar_OM']) assert.equal(storefrontLanguage(value), 'ar')
})
