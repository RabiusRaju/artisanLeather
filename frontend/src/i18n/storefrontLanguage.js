export function storefrontLanguage(value) {
  return /^ar(?:[-_]|$)/i.test(String(value)) ? 'ar' : 'en'
}
