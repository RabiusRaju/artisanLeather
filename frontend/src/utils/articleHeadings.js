export function normalizeArticleHeadings(html = '', slug, language) {
  const normalized = html
    .replace(/<h1(\s[^>]*)?>/gi, '<h2$1>')
    .replace(/<\/h1>/gi, '</h2>')
  if (slug === 'how-to-choose-the-best-hardware-for-leather-bags' && language === 'en') {
    return normalized.replace(/<h3(\s[^>]*)?>Introduction<\/h3>/i, '<h2$1>Introduction</h2>')
  }
  if (slug === 'frequently-asked-questions-about-leather-wallets' && language === 'ar' && !/<h2\b/i.test(normalized)) {
    return normalized.replace(/<(\/?)h3\b/gi, '<$1h2')
  }
  return normalized
}
