import { Helmet } from 'react-helmet-async'
import SEO from '../components/SEO'
import Hero from '../components/Hero'
import Collections from '../components/Collections'
import Story from '../components/Story'
import FeaturedBrands from '../components/FeaturedBrands'
import Stats from '../components/Stats'
import BestSellers from '../components/BestSellers'
import Testimonials from '../components/Testimonials'
import { useSettings } from '../hooks/useSettings'
import { useTranslation } from 'react-i18next'
import { DEFAULT_BUSINESS_PHONE, DEFAULT_WHATSAPP_NUMBER, normalizePhoneNumber } from '../lib/contact'

const websiteSchema = {
  '@context': 'https://schema.org',
  '@type': 'WebSite',
  name: 'Artisan Leather',
  url: 'https://artisanleatherom.com',
}

export default function Home() {
  const s = useSettings()
  const { i18n } = useTranslation()
  const isArabic = i18n.language?.startsWith('ar')
  const phone = s['business.phone'] || DEFAULT_BUSINESS_PHONE
  const whatsapp = normalizePhoneNumber(s['business.whatsapp'] || DEFAULT_WHATSAPP_NUMBER)
  const organizationSchema = {
    '@context': 'https://schema.org',
    '@type': 'Organization',
    name: 'Artisan Leather',
    url: 'https://artisanleatherom.com',
    logo: 'https://artisanleatherom.com/logo.png',
    description: 'Premium genuine leather goods — wallets, bags, belts and accessories carefully selected by a brand based in Muscat, Oman.',
    telephone: phone,
    address: { '@type': 'PostalAddress', addressLocality: 'Muscat', addressCountry: 'OM' },
    contactPoint: {
      '@type': 'ContactPoint',
      telephone: `+${whatsapp}`,
      contactType: 'customer service',
      availableLanguage: ['English', 'Arabic'],
    },
    sameAs: [
      s['social.instagram'],
      s['social.facebook'],
    ].filter(profile => /^https:\/\/(www\.)?(facebook|instagram)\.com\//i.test(profile)),
  }

  return (
    <main>
      <SEO
        url="/"
        title={(isArabic ? s['homepage.seo.meta_title_ar'] : s['homepage.seo.meta_title']) || undefined}
        description={(isArabic ? s['homepage.seo.meta_description_ar'] : s['homepage.seo.meta_description']) || undefined}
        type="website"
      />
      <Helmet>
        <script type="application/ld+json">{JSON.stringify(organizationSchema)}</script>
        <script type="application/ld+json">{JSON.stringify(websiteSchema)}</script>
      </Helmet>
      <Hero />
      <Collections />
      <Story />
      <FeaturedBrands />
      <Stats />
      <BestSellers />
      <Testimonials />
    </main>
  )
}
