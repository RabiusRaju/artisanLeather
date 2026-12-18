export function localizeLegalSections(sections, isArabic) {
  if (!Array.isArray(sections)) return []

  return sections
    .filter(section => section && typeof section === 'object')
    .map(section => ({
      heading: String((isArabic && section.heading_ar) ? section.heading_ar : (section.heading ?? '')),
      body: String((isArabic && section.body_ar) ? section.body_ar : (section.body ?? '')),
    }))
}

const HTTPS_LINK_PATTERN = /https:\/\/[^\s]+/gi
const TRAILING_PUNCTUATION_PATTERN = /[.,;:!?\])}]+$/

export function tokenizeLegalText(value) {
  const text = String(value ?? '')
  const tokens = []
  let offset = 0

  for (const match of text.matchAll(HTTPS_LINK_PATTERN)) {
    const start = match.index ?? 0
    const candidate = match[0]
    const href = candidate.replace(TRAILING_PUNCTUATION_PATTERN, '')
    const trailing = candidate.slice(href.length)

    if (start > offset) tokens.push({ type: 'text', value: text.slice(offset, start) })

    try {
      const url = new URL(href)
      const isSafe = url.protocol === 'https:' && !url.username && !url.password

      tokens.push(isSafe
        ? { type: 'link', value: href, href: url.href }
        : { type: 'text', value: href })
    } catch {
      tokens.push({ type: 'text', value: href })
    }

    if (trailing) tokens.push({ type: 'text', value: trailing })
    offset = start + candidate.length
  }

  if (offset < text.length) tokens.push({ type: 'text', value: text.slice(offset) })

  return tokens.length ? tokens : [{ type: 'text', value: text }]
}
