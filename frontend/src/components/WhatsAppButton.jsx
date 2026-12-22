import { motion } from 'framer-motion'
import { FaWhatsapp } from 'react-icons/fa'
import { useSetting } from '../hooks/useSettings'
import { trackWhatsAppClick } from '../lib/tracking'
import { DEFAULT_WHATSAPP_NUMBER, normalizePhoneNumber } from '../lib/contact'

export default function WhatsAppButton() {
  const whatsapp = useSetting('business.whatsapp', DEFAULT_WHATSAPP_NUMBER)
  const message  = useSetting('orders.whatsapp_message', "Hello Artisan Leather, I'm interested in your products.")
  const href = `https://wa.me/${normalizePhoneNumber(whatsapp)}?text=${encodeURIComponent(message)}`

  return (
    <motion.a
      href={href}
      target="_blank"
      rel="noopener noreferrer"
      onClick={() => trackWhatsAppClick('floating_button')}
      initial={{ scale: 0, opacity: 0 }}
      animate={{ scale: 1, opacity: 1 }}
      transition={{ delay: 2.5, type: 'spring', stiffness: 200 }}
      whileHover={{ scale: 1.08 }}
      whileTap={{ scale: 0.95 }}
      className="fixed bottom-8 right-8 z-50 bg-[#25D366] text-white flex items-center justify-center w-14 h-14 rounded-full shadow-2xl shadow-black/40"
      aria-label="Chat on WhatsApp"
    >
      <FaWhatsapp size={26} />
    </motion.a>
  )
}
