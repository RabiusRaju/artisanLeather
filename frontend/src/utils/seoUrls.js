const SITE_URL = 'https://artisanleatherom.com'

function buildUrl(path, language) {
  const url = new URL(path || '/', SITE_URL)
  url.searchParams.delete('lang')

  if (language === 'ar') {
    url.searchParams.set('lang', 'ar')
  }

  return url.toString()
}

export function getLocalizedSeoUrls(path, language) {
  const canonicalLanguage = language === 'ar' ? 'ar' : 'en'

  return {
    canonical: buildUrl(path, canonicalLanguage),
    english: buildUrl(path, 'en'),
    arabic: buildUrl(path, 'ar'),
  }
}

