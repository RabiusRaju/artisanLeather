import { useEffect, useState } from 'react'
import { useLocation } from 'react-router-dom'
import { Helmet } from 'react-helmet-async'
import { useSettings } from '../hooks/useSettings'
import { clearTrackingQueues, flushTrackingQueues, trackPageView } from '../lib/tracking'

const ID_PATTERNS = {
  ga4: /^G-[A-Z0-9]+$/,
  gtm: /^GTM-[A-Z0-9]+$/,
  pixel: /^\d{5,20}$/,
  clarity: /^[a-z0-9]+$/i,
}

function validId(value, pattern) {
  const id = String(value || '').trim()
  return pattern.test(id) ? id : ''
}

function injectScriptSrc(id, src) {
  if (document.getElementById(id)) return
  const element = document.createElement('script')
  element.id = id
  element.async = true
  element.src = src
  document.head.appendChild(element)
}

function initializeGa4(measurementId) {
  window.dataLayer = window.dataLayer || []
  window.gtag = window.gtag || function gtag() { window.dataLayer.push(arguments) }
  window.__artisanGa4Ids = window.__artisanGa4Ids || new Set()
  if (window.__artisanGa4Ids.has(measurementId)) return
  window.__artisanGa4Ids.add(measurementId)
  window.gtag('js', new Date())
  window.gtag('config', measurementId, { send_page_view: false })
  injectScriptSrc('ga4-loader', `https://www.googletagmanager.com/gtag/js?id=${encodeURIComponent(measurementId)}`)
}

function initializeGtm(containerId) {
  if (document.getElementById('gtm-loader')) return
  window.artisanGtmLayer = window.artisanGtmLayer || []
  window.artisanGtmLayer.push({ 'gtm.start': Date.now(), event: 'gtm.js' })
  injectScriptSrc('gtm-loader', `https://www.googletagmanager.com/gtm.js?id=${encodeURIComponent(containerId)}&l=artisanGtmLayer`)
}

function initializeMeta(pixelId) {
  if (!window.fbq) {
    const fbq = function fbq() {
      if (fbq.callMethod) fbq.callMethod.apply(fbq, arguments)
      else fbq.queue.push(arguments)
    }
    fbq.push = fbq
    fbq.loaded = true
    fbq.version = '2.0'
    fbq.queue = []
    window.fbq = fbq
    window._fbq = fbq
  }
  window.__artisanMetaPixelIds = window.__artisanMetaPixelIds || new Set()
  if (!window.__artisanMetaPixelIds.has(pixelId)) {
    window.__artisanMetaPixelIds.add(pixelId)
    window.fbq('init', pixelId)
  }
  injectScriptSrc('meta-pixel-loader', 'https://connect.facebook.net/en_US/fbevents.js')
}

function initializeClarity(projectId) {
  if (document.getElementById('ms-clarity-loader')) return
  window.clarity = window.clarity || function clarity() {
    window.clarity.q = window.clarity.q || []
    window.clarity.q.push(arguments)
  }
  injectScriptSrc('ms-clarity-loader', `https://www.clarity.ms/tag/${encodeURIComponent(projectId)}`)
}

export default function Analytics() {
  const settings = useSettings()
  const { pathname } = useLocation()
  const [analyticsAllowed, setAnalyticsAllowed] = useState(() => (
    typeof window !== 'undefined' && localStorage.getItem('al_cookie_consent') === 'accepted'
  ))

  const ga4 = validId(settings['seo.google_analytics'], ID_PATTERNS.ga4)
  const gtm = validId(settings['seo.google_tag_manager'], ID_PATTERNS.gtm)
  const pixel = validId(settings['seo.meta_pixel'], ID_PATTERNS.pixel)
  const clarity = validId(settings['seo.clarity'], ID_PATTERNS.clarity)
  const gsc = String(settings['seo.search_console'] || '').trim()

  useEffect(() => {
    const updateConsent = () => {
      const accepted = localStorage.getItem('al_cookie_consent') === 'accepted'
      setAnalyticsAllowed(accepted)
      if (!accepted) clearTrackingQueues()
    }
    window.addEventListener('al-cookie-consent', updateConsent)
    window.addEventListener('storage', updateConsent)
    return () => {
      window.removeEventListener('al-cookie-consent', updateConsent)
      window.removeEventListener('storage', updateConsent)
    }
  }, [])

  useEffect(() => {
    if (!analyticsAllowed) return
    if (ga4) initializeGa4(ga4)
    if (gtm) initializeGtm(gtm)
    if (pixel) initializeMeta(pixel)
    if (clarity) initializeClarity(clarity)
    flushTrackingQueues()
  }, [analyticsAllowed, ga4, gtm, pixel, clarity])

  useEffect(() => {
    if (!analyticsAllowed || (!ga4 && !pixel)) return
    const timer = setTimeout(() => trackPageView(pathname, document.title), 50)
    return () => clearTimeout(timer)
  }, [analyticsAllowed, pathname, ga4, pixel])

  return gsc ? (
    <Helmet>
      <meta name="google-site-verification" content={gsc} />
    </Helmet>
  ) : null
}
