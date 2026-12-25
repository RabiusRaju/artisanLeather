import { Tailoring } from '../components/JacketOptions'
import { cartKey, orderOptions } from '../lib/jacket'
import { useTranslation } from 'react-i18next'
import SEO from '../components/SEO'
import { useSetting } from '../hooks/useSettings'
import { useState, useEffect, useRef } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import { motion } from 'framer-motion'
import { HiArrowLeft, HiLockClosed } from 'react-icons/hi'
import { FaWhatsapp, FaMoneyBillWave } from 'react-icons/fa'
import { useCart }     from '../context/CartContext'
import { useCurrency } from '../context/CurrencyContext'
import { useAuth }     from '../context/AuthContext'
import { useToast }    from '../context/ToastContext'
import { placeOrder }  from '../services/api'
import { checkoutAttempt, finishAttempt } from '../lib/checkoutAttempt'
import { DEFAULT_WHATSAPP_NUMBER, normalizePhoneNumber } from '../lib/contact'
import { createMetaOrderTracking, trackAddPaymentInfo, trackWhatsAppClick } from '../lib/tracking'
import { getUtmParams } from '../lib/utm'

const omanGovernorates = [
  'Muscat', 'Dhofar', 'Musandam', 'Al Buraimi', 'Al Batinah North',
  'Al Batinah South', 'Al Dakhliyah', 'Al Dhahirah', 'Al Sharqiyah North',
  'Al Sharqiyah South', 'Al Wusta',
]

// Re-enable only alongside server approval and verified payment instructions.
const paymentMethods = [
  {
    id: 'cod',
    label: 'Cash on Delivery',
    desc: 'Pay when your order arrives. Available across Oman.',
    icon: FaMoneyBillWave,
    color: 'text-green-400',
  },
  {
    id: 'whatsapp',
    label: 'Order via WhatsApp',
    desc: 'Complete your order on WhatsApp. Our team will confirm the details.',
    icon: FaWhatsapp,
    color: 'text-[#25D366]',
  },
]

function Field({ label, required, children }) {
  return (
    <div>
      <label className="block text-[9px] tracking-[0.35em] uppercase text-white/35 mb-2">
        {label} {required && <span className="text-gold">*</span>}
      </label>
      {children}
    </div>
  )
}

const inputCls = 'min-w-0 max-w-full w-full bg-dark border border-white/10 focus:border-gold/50 text-white placeholder-white/15 px-4 py-3.5 text-sm outline-none transition-colors duration-300'
const selectCls = inputCls + ' appearance-none cursor-pointer'

export default function CheckoutPage() {
  const { i18n } = useTranslation()
  const isAr = i18n.language?.startsWith('ar')
  const { items, subtotal, clearCart, coupon, discount, total: cartTotal } = useCart()
  const { format, currency, convert } = useCurrency()
  const { user, getLastOrder } = useAuth()
  const { toast } = useToast()
  const navigate   = useNavigate()
  const waNumber = normalizePhoneNumber(useSetting('business.whatsapp', DEFAULT_WHATSAPP_NUMBER))
  const total      = cartTotal
  const [tailoring, setTailoring] = useState({})
  const hasPreorder = items.some((item) => item.is_preorder || item.ctaType === 'pre_order')

  const [payment, setPayment] = useState('cod')
  const submitting = useRef(false)
  const [loading, setLoading] = useState(false)
  const [form, setForm] = useState({
    firstName: '', lastName: '', email: '', phone: '',
    governorate: '', city: '', address: '', notes: '',
  })

  const set = (field) => (e) => setForm((f) => ({ ...f, [field]: e.target.value }))

  // Pre-fill checkout details for signed-in customers
  useEffect(() => {
    if (!user) return

    const [firstName, ...rest] = (user.name || '').split(' ')
    setForm((f) => ({
      ...f,
      firstName: f.firstName || firstName || '',
      lastName:  f.lastName  || rest.join(' '),
      email:     f.email     || user.email || '',
      phone:     f.phone     || user.phone || '',
    }))

    getLastOrder().then((last) => {
      if (!last) return
      setForm((f) => ({
        ...f,
        firstName:   f.firstName   || last.first_name   || '',
        lastName:    f.lastName    || last.last_name    || '',
        phone:       f.phone       || last.phone        || '',
        governorate: f.governorate || last.governorate  || '',
        city:        f.city        || last.city         || '',
        address:     f.address     || last.address      || '',
      }))
    }).catch(() => {})
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [user])

  // If cart is empty, redirect back
  if (items.length === 0) {
    return (
      <div className="min-h-screen bg-dark flex items-center justify-center px-6">
        <div className="text-center">
          <p className="text-white/40 mb-6 font-light">{isAr ? 'سلتك فارغة.' : 'Your cart is empty.'}</p>
          <Link to="/collections" className="text-gold text-sm tracking-widest uppercase">
            {isAr ? 'تسوق الآن ←' : 'Go Shopping →'}
          </Link>
        </div>
      </div>
    )
  }

  const waLines = items.map(
    (i) => `• ${i.name} (${[i.colorName, i.size, i.sku].filter(Boolean).join(' · ')}) × ${i.quantity} — OMR ${(i.price * i.quantity).toFixed(3)}`
  ).join('\n')
  const waMessage = encodeURIComponent(
    `Hello Artisan Leather, I'd like to order:\n\n${waLines}\n\nTotal: OMR ${total.toFixed(3)}\n\nDelivery to: ${form.city || '...'}, ${form.governorate || 'Oman'}\nName: ${form.firstName} ${form.lastName}\nPhone: ${form.phone}`
  )

  const handlePlaceOrder = async (e) => {
    e.preventDefault()
    if (submitting.current) return

    if (!hasPreorder) {
      trackAddPaymentInfo({
        paymentType: payment,
        value: convert(total),
        currency: currency.code,
        items: items.map((item) => ({ ...item, price: convert(item.price) })),
      })
    }

    if (!hasPreorder && payment === 'whatsapp') {
      trackWhatsAppClick('checkout')
      window.open(`https://wa.me/${waNumber}?text=${waMessage}`, '_blank')
      return
    }

    submitting.current = true
    setLoading(true)
    let attempt
    try {
      const payload = {
        first_name:     form.firstName,
        last_name:      form.lastName,
        email:          form.email,
        phone:          form.phone,
        governorate:    form.governorate,
        city:           form.city,
        address:        form.address,
        notes:          form.notes || null,
        payment_method: hasPreorder ? 'pending_confirmation' : payment,
        currency_code:  currency.code,
        currency_rate:  parseFloat(currency.rate),
        items: items.map(item => ({
          ...orderOptions(item, tailoring[item.lineKey] || { unit: 'cm' }),
          product_id:   item.id,
          product_name: item.name,
          color_name:   item.colorName,
          color_hex:    item.colorHex,
          quantity:     item.quantity,
          is_preorder:  item.is_preorder || item.ctaType === 'pre_order',
          unit_price:   parseFloat(item.price),
        })),
        coupon_code: coupon?.code || null,
        utm_source:   getUtmParams().utm_source   || null,
        utm_medium:   getUtmParams().utm_medium   || null,
        utm_campaign: getUtmParams().utm_campaign || null,
      }

      attempt = await checkoutAttempt(payload)
      if (!attempt) {
        if (!window.confirm(isAr ? 'قد يكون الطلب السابق قد تم. هل تأكدت من حالته وتريد بدء طلب جديد؟' : 'Your previous order may have succeeded. Have you checked its status and want to start a new order?')) {
          submitting.current = false
          setLoading(false)
          return
        }
        sessionStorage.removeItem('al_checkout_pending_v1')
        attempt = await checkoutAttempt(payload)
      }
      payload.checkout_key = attempt.checkout_key
      payload.checkout_context = attempt.checkout_context
      const metaTracking = createMetaOrderTracking(attempt.eventId)
      if (metaTracking) payload.meta_tracking = metaTracking

      const res = await placeOrder(payload)
      const orderNum = res.data.order_number
      if (!orderNum) throw new Error('Missing confirmation')
      clearCart()
      finishAttempt(attempt.checkout_key)
      navigate('/order-confirmation', {
        state: {
          orderNum,
          form,
          items: [...items],
          total,
          trackingTotal: convert(total),
          trackingCurrency: currency.code,
          payment: hasPreorder ? 'pending_confirmation' : payment,
          metaEventId: res.data.event_id ?? undefined,
        }
      })
    } catch (err) {
      if (err.response?.status === 422 && items.some(item => item.variantId)) {
        toast(isAr ? 'تحقق من المقاسات والسعر والتوفر قبل المتابعة.' : 'Check measurements, current price and availability before continuing.', { type: 'error' })
        return
      }
      const refresh = err.response?.data?.code === 'checkout_refresh_required'
      const message = refresh
        ? (isAr ? 'حدّث الصفحة وتحقق من حالة أي طلب سابق قبل الإرسال من جديد.' : 'Refresh checkout and check any previous order before submitting again.')
        : (isAr ? 'تعذر تأكيد الطلب. تحقق من حالة الطلب قبل إعادة الإرسال.' : 'Order not confirmed. Check its status before submitting again.')
      toast(message, { type: 'error' })
      submitting.current = false
      setLoading(false)
    }
  }

  return (
    <div className="min-h-screen bg-dark">

      <SEO title="Secure Checkout" description="Complete your Artisan Leather order securely." url="/checkout" noIndex />

      {/* Header */}
      <section className="pt-36 pb-10 px-6 lg:px-12 border-b border-gold/10 bg-dark-100">
        <div className="max-w-7xl mx-auto">
          {/* Progress */}
          <div className="flex flex-wrap items-center gap-3 mb-6">
            {(isAr ? ['السلة', 'إتمام الطلب', 'التأكيد'] : ['Cart', 'Checkout', 'Confirmation']).map((step, i) => (
              <div key={step} className="flex min-w-0 items-center gap-3">
                <div className={`flex items-center gap-2 text-[9px] tracking-[0.3em] uppercase ${
                  i === 1 ? 'text-gold' : i < 1 ? 'text-white/40' : 'text-white/20'
                }`}>
                  <span className={`w-5 h-5 rounded-full border flex items-center justify-center text-[8px] ${
                    i === 1 ? 'border-gold bg-gold text-dark font-bold' :
                    i < 1 ? 'border-white/30 text-white/40' : 'border-white/15 text-white/20'
                  }`}>
                    {i + 1}
                  </span>
                  {step}
                </div>
                {i < 2 && <div className={`hidden sm:block w-8 h-px ${i < 1 ? 'bg-gold/30' : 'bg-white/10'}`} />}
              </div>
            ))}
          </div>

          <motion.div initial={{ opacity: 0, y: 12 }} animate={{ opacity: 1, y: 0 }}>
            <p className="text-gold/60 tracking-[0.5em] uppercase text-[10px] mb-3">{isAr ? 'الخطوة الأخيرة' : 'Almost There'}</p>
            <h1 className="font-serif text-4xl md:text-5xl text-white font-light">{isAr ? 'إتمام الطلب' : 'Checkout'}</h1>
          </motion.div>
        </div>
      </section>

      <form onSubmit={handlePlaceOrder}>
        {items.filter(item => item.tailoring).map(item => <Tailoring key={item.lineKey} item={item} ar={isAr}
          value={tailoring[item.lineKey] || { unit: 'cm' }} change={value => setTailoring(prev => ({ ...prev, [item.lineKey]: value }))} />)}
        <div className="max-w-7xl mx-auto px-6 lg:px-12 py-12">
          <div className="grid grid-cols-1 lg:grid-cols-3 [overflow-wrap:anywhere] gap-12 lg:gap-16 items-start">

            {/* LEFT — Delivery + Payment */}
            <div className="lg:col-span-2 space-y-12">

              {/* Delivery details */}
              <motion.div
                initial={{ opacity: 0, y: 20 }}
                animate={{ opacity: 1, y: 0 }}
                transition={{ delay: 0.1 }}
              >
                <h2 className="font-serif text-2xl text-white mb-8 flex items-center gap-3">
                  <span className="w-7 h-7 rounded-full border border-gold/40 flex items-center justify-center text-gold/60 text-xs">1</span>
                  {isAr ? 'بيانات التوصيل' : 'Delivery Details'}
                </h2>

                <div className="grid grid-cols-1 sm:grid-cols-2 gap-5">
                  <Field label={isAr ? 'الاسم الأول' : 'First Name'} required>
                    <input required className={inputCls} value={form.firstName} onChange={set('firstName')} placeholder="Mohammed" />
                  </Field>
                  <Field label={isAr ? 'اسم العائلة' : 'Last Name'} required>
                    <input required className={inputCls} value={form.lastName} onChange={set('lastName')} placeholder="Al Rashidi" />
                  </Field>
                  <Field label={isAr ? 'البريد الإلكتروني' : 'Email Address'} required>
                    <input required type="email" dir="ltr" className={inputCls} value={form.email} onChange={set('email')} placeholder="hello@example.com" />
                  </Field>
                  <Field label={isAr ? 'رقم الهاتف' : 'Phone Number'} required>
                    <div dir="ltr" className="flex min-w-0">
                      <span className="bg-dark-100 border border-r-0 border-white/10 px-3.5 flex items-center text-white/35 text-sm flex-shrink-0">
                        +968
                      </span>
                      <input
                        required
                        type="tel"
                        className={inputCls + ' rounded-l-none border-l-0'}
                        value={form.phone}
                        onChange={set('phone')}
                        placeholder="9123 4567"
                      />
                    </div>
                  </Field>
                  <Field label={isAr ? 'المحافظة' : 'Governorate'} required>
                    <select required className={selectCls} value={form.governorate} onChange={set('governorate')}>
                      <option value="">{isAr ? 'اختر المحافظة…' : 'Select governorate…'}</option>
                      {omanGovernorates.map((g) => <option key={g} value={g}>{g}</option>)}
                    </select>
                  </Field>
                  <Field label={isAr ? 'المدينة / الولاية' : 'City / Wilayat'} required>
                    <input required className={inputCls} value={form.city} onChange={set('city')} placeholder={isAr ? 'مثال: السيب' : 'e.g. Al Seeb'} />
                  </Field>
                  <Field label={isAr ? 'عنوان الشارع' : 'Street Address'} required>
                    <input required className={inputCls + ' sm:col-span-2'} value={form.address} onChange={set('address')} placeholder={isAr ? 'المبنى، الشارع، المنطقة…' : 'Building, Street, Area…'} />
                  </Field>
                  <div className="sm:col-span-2">
                    <Field label={isAr ? 'ملاحظات الطلب (اختياري)' : 'Order Notes (optional)'}>
                      <textarea
                        rows={3}
                        className={inputCls + ' resize-none'}
                        value={form.notes}
                        onChange={set('notes')}
                        placeholder={isAr ? 'تعليمات خاصة أو رسالة هدية أو وقت التوصيل المفضل…' : 'Special instructions, gift message, preferred delivery time…'}
                      />
                    </Field>
                  </div>
                </div>
              </motion.div>

              {/* Payment method / pre-order confirmation */}
              <motion.div
                initial={{ opacity: 0, y: 20 }}
                animate={{ opacity: 1, y: 0 }}
                transition={{ delay: 0.2 }}
              >
                <h2 className="font-serif text-2xl text-white mb-8 flex items-center gap-3">
                  <span className="w-7 h-7 rounded-full border border-gold/40 flex items-center justify-center text-gold/60 text-xs">2</span>
                  {isAr ? (hasPreorder ? 'التأكيد والدفع' : 'طريقة الدفع') : hasPreorder ? 'Confirmation & Payment' : 'Payment Method'}
                </h2>

                {hasPreorder ? (
                  <div className="border border-gold/25 bg-gold/5 p-6">
                    <p className="text-gold text-sm font-medium mb-3">{isAr ? 'لا يلزم الدفع الآن' : 'No payment is required now'}</p>
                    <p className="text-white/45 text-sm font-light leading-relaxed">
                      {isAr ? 'أرسل طلبك وسنتواصل معك لتأكيد التوفر والتفاصيل وتكلفة التوصيل والسعر الإجمالي والمدة التقديرية للتجهيز والتوصيل. يبدأ التصنيع بعد موافقتك وإتمام الدفع.' : `Submit your order request and our team will contact you to confirm product availability,
                      final product details, delivery charge, total price, and the estimated preparation and
                      delivery timeline. Production starts only after you approve the details and complete payment.`}
                    </p>
                  </div>
                ) : <div className="space-y-3">
                  {paymentMethods.map((method) => {
                    const Icon = method.icon
                    const active = payment === method.id
                    return (
                      <label
                        key={method.id}
                        className={`flex items-start gap-5 p-5 border cursor-pointer transition-all duration-300 ${
                          active ? 'border-gold/40 bg-gold/5' : 'border-white/8 hover:border-white/20'
                        }`}
                      >
                        <input
                          type="radio"
                          name="payment"
                          value={method.id}
                          checked={active}
                          onChange={() => setPayment(method.id)}
                          className="sr-only"
                        />
                        {/* Custom radio */}
                        <div className={`w-4 h-4 rounded-full border flex-shrink-0 mt-0.5 flex items-center justify-center transition-colors duration-300 ${
                          active ? 'border-gold' : 'border-white/25'
                        }`}>
                          {active && <div className="w-2 h-2 rounded-full bg-gold" />}
                        </div>

                        <Icon size={18} className={`${method.color} flex-shrink-0 mt-0.5`} />

                        <div className="flex-1 min-w-0">
                          <p className={`text-sm font-medium mb-0.5 transition-colors duration-300 ${active ? 'text-white' : 'text-white/60'}`}>
                            {isAr ? { cod: 'الدفع عند الاستلام', whatsapp: 'الطلب عبر واتساب' }[method.id] : method.label}
                          </p>
                          <p className="text-white/30 text-xs font-light leading-relaxed">{isAr ? { cod: 'ادفع عند استلام طلبك.', whatsapp: 'أكمل طلبك عبر واتساب.' }[method.id] : method.desc}</p>
                        </div>
                      </label>
                    )
                  })}
                </div>}

              </motion.div>

              <Link
                to="/cart"
                className="inline-flex items-center gap-2 text-white/30 hover:text-gold text-[10px] tracking-[0.25em] uppercase transition-colors duration-300 group"
              >
                <HiArrowLeft size={12} className="group-hover:-translate-x-1 transition-transform duration-300" />
                {isAr ? 'العودة إلى السلة' : 'Back to Cart'}
              </Link>
            </div>

            {/* RIGHT — Order Summary */}
            <motion.div
              initial={{ opacity: 0, y: 20 }}
              animate={{ opacity: 1, y: 0 }}
              transition={{ delay: 0.3 }}
              className="lg:sticky lg:top-28"
            >
              <div className="border border-gold/15 p-7">
                <h2 className="font-serif text-xl text-white mb-7">{isAr ? 'طلبك' : 'Your Order'}</h2>

                {/* Items */}
                <div className="space-y-4 mb-6">
                  {items.map((item) => (
                    <div key={cartKey(item)} className="flex gap-3">
                      <div className="w-12 h-12 flex-shrink-0 relative overflow-hidden" style={{ background: item.gradient }}>
                        {item.image && (
                          <img src={item.image} alt={item.name} className="absolute inset-0 w-full h-full object-cover" />
                        )}
                      </div>
                      <div className="flex-1 min-w-0">
                        <p className="text-white/70 text-sm leading-snug truncate">{isAr && item.name_ar ? item.name_ar : item.name}</p>
                        <p className="text-white/30 text-xs mt-0.5">{item.sku ? [isAr ? item.colorAr : item.colorName, item.size, item.sku].join(' · ') : item.colorName} · Qty {item.quantity}</p>
                        {(item.is_preorder || item.ctaType === 'pre_order') && (
                          <p className="text-gold/70 text-[9px] tracking-widest uppercase mt-1">{isAr ? 'حسب الطلب' : 'Made to order'}</p>
                        )}
                      </div>
                      <p className="text-white/50 text-sm flex-shrink-0">
                        {format((item.price * item.quantity))}
                      </p>
                    </div>
                  ))}
                </div>

                <div className="border-t border-white/8 pt-5 space-y-3 mb-6">
                  <div className="flex flex-wrap justify-between gap-2 text-sm">
                    <span className="text-white/45">{isAr ? 'المجموع الفرعي' : 'Subtotal'}</span>
                    <span className="text-white/70">{format(subtotal)}</span>
                  </div>
                  {discount > 0 && (
                    <div className="flex flex-wrap justify-between gap-2 text-sm">
                      <span className="text-white/45">Discount {coupon?.code ? `(${coupon.code})` : ''}</span>
                      <span className="text-green-400">−{format(discount)}</span>
                    </div>
                  )}
                  <div className="flex flex-wrap justify-between gap-2 text-sm">
                    <span className="text-white/45">{isAr ? 'التوصيل' : 'Shipping'}</span>
                    <span className="text-gold text-[10px] tracking-wider uppercase">{isAr ? 'تُحدّد الرسوم بشكل منفصل' : 'Confirmed separately'}</span>
                  </div>
                </div>

                <div className="border-t border-gold/20 pt-5 mb-8">
                  <div className="flex flex-wrap justify-between items-baseline gap-2">
                    <span className="text-white text-sm">{isAr ? 'مجموع المنتجات' : 'Product Subtotal'}</span>
                    <span className="font-serif text-2xl text-gold">{format(total)}</span>
                  </div>
                </div>

                {/* Place Order */}
                <button
                  type="submit"
                  disabled={loading}
                  className="w-full py-4 bg-gold text-dark text-[10px] tracking-[0.35em] uppercase font-bold hover:bg-gold-300 active:scale-[0.99] transition-all duration-300 disabled:opacity-60 flex items-center justify-center gap-2"
                >
                  {loading ? (
                    <span>{isAr ? 'جارٍ إرسال الطلب…' : 'Placing Order…'}</span>
                  ) : (
                    <>
                      <HiLockClosed size={12} />
                      {isAr ? (hasPreorder ? 'إرسال طلب الشراء' : payment === 'whatsapp' ? 'المتابعة عبر واتساب' : 'تأكيد الطلب') : hasPreorder ? 'Submit Order Request' : payment === 'whatsapp' ? 'Continue on WhatsApp' : 'Place Order'}
                    </>
                  )}
                </button>

                <div className="mt-5 space-y-2">
                  {[
                    hasPreorder ? 'No payment due until confirmation' : 'Secure checkout',
                    'Delivery charge confirmed separately',
                    '7-day returns on eligible ready-to-ship items',
                  ].map((t) => (
                    <div key={t} className="flex items-center gap-2 text-white/25 text-[10px]">
                      <span className="text-gold/40">✓</span> {isAr ? ({
                        'No payment due until confirmation': 'لا يلزم الدفع حتى التأكيد',
                        'Secure checkout': 'دفع آمن',
                        'Delivery charge confirmed separately': 'تُحدّد رسوم التوصيل بشكل منفصل',
                        '7-day returns on eligible ready-to-ship items': 'الإرجاع خلال ٧ أيام للمنتجات المؤهلة الجاهزة للشحن',
                      }[t] || t) : t}
                    </div>
                  ))}
                </div>
              </div>
            </motion.div>

          </div>
        </div>
      </form>
    </div>
  )
}
