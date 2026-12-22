export const DEFAULT_BUSINESS_PHONE = '+968 77057472'
export const DEFAULT_WHATSAPP_NUMBER = '96877057472'

export function normalizePhoneNumber(value = DEFAULT_WHATSAPP_NUMBER) {
  return String(value).replace(/[^0-9]/g, '')
}
