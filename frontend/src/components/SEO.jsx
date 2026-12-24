import { Helmet } from 'react-helmet-async'
import { useTranslation } from 'react-i18next'
import { getLocalizedSeoUrls } from '../utils/seoUrls'

const SITE_NAME  = 'Artisan Leather'
const SITE_URL   = 'https://artisanleatherom.com'
const DEFAULT_DESC = 'Explore premium leather wallets, bags, belts and accessories from Artisan Leather, a leather goods brand based in Muscat, Oman.'
const DEFAULT_IMG  = `${SITE_URL}/og-image.jpg`

export default function SEO({
  title,
  description = DEFAULT_DESC,
  image       = DEFAULT_IMG,
  imageAlt,
  url,
  type        = 'website',
  noIndex     = false,
}) {
  const { i18n } = useTranslation()
  const language = i18n.resolvedLanguage || i18n.language || 'en'
  const hasBrandSuffix = title && /artisan leather|أرتيزان ليذر/i.test(title)
  const fullTitle = title
    ? (hasBrandSuffix ? title : `${title} | ${SITE_NAME}`)
    : `${SITE_NAME} — Luxury Leather Goods, Muscat Oman`
  const localizedUrls = getLocalizedSeoUrls(url || '/', language)
  const isArabic = language === 'ar'

  return (
    <Helmet>
      {/* Basic */}
      <title>{fullTitle}</title>
      <meta name="description" content={description} />
      <link rel="canonical" href={localizedUrls.canonical} />
      <link rel="alternate" hrefLang="en" href={localizedUrls.english} />
      <link rel="alternate" hrefLang="ar" href={localizedUrls.arabic} />
      <link rel="alternate" hrefLang="x-default" href={localizedUrls.english} />
      {noIndex && <meta name="robots" content="noindex,nofollow" />}

      {/* Open Graph */}
      <meta property="og:type"        content={type} />
      <meta property="og:title"       content={fullTitle} />
      <meta property="og:description" content={description} />
      <meta property="og:image"       content={image} />
      {imageAlt && <meta property="og:image:alt" content={imageAlt} />}
      <meta property="og:url"         content={localizedUrls.canonical} />
      <meta property="og:site_name"   content={SITE_NAME} />
      <meta property="og:locale"      content={isArabic ? 'ar_OM' : 'en_OM'} />

      {/* Twitter Card */}
      <meta name="twitter:card"        content="summary_large_image" />
      <meta name="twitter:title"       content={fullTitle} />
      <meta name="twitter:description" content={description} />
      <meta name="twitter:image"       content={image} />
      {imageAlt && <meta name="twitter:image:alt" content={imageAlt} />}

      {/* Geo / region tags for Oman */}
      <meta name="geo.region"   content="OM" />
      <meta name="geo.placename" content="Muscat" />
    </Helmet>
  )
}
