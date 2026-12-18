export function localizeLegalSections(sections, isArabic) {
  if (!Array.isArray(sections)) return []

  return sections
    .filter(section => section && typeof section === 'object')
    .map(section => ({
      heading: String((isArabic && section.heading_ar) ? section.heading_ar : (section.heading ?? '')),
      body: String((isArabic && section.body_ar) ? section.body_ar : (section.body ?? '')),
    }))
}
