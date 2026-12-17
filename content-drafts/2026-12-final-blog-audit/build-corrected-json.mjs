import fs from 'node:fs'
import path from 'node:path'

const root = path.dirname(new URL(import.meta.url).pathname)
const backupPath = path.join(root, 'backups', 'staging-posts-52-53-54-74-75-76-77-78-before.json')
const outputDir = path.join(root, 'corrected-json')
const posts = JSON.parse(fs.readFileSync(backupPath, 'utf8'))

const byId = new Map(posts.map((post) => [post.id, post]))
const requiredIds = [52, 53, 54, 74, 75, 76, 77, 78]

for (const id of requiredIds) {
  const post = byId.get(id)
  if (!post || post.is_published !== false || post.published_at !== null) {
    throw new Error(`Post ${id} is missing or no longer an unpublished draft.`)
  }
}

const exactReplace = (value, search, replacement, label) => {
  if (!value.includes(search)) {
    throw new Error(`Expected text not found: ${label}`)
  }

  return value.replace(search, replacement)
}

const appendBeforeFaq = (value, html, label) => exactReplace(value, '<h2>Frequently asked questions</h2>', `${html}<h2>Frequently asked questions</h2>`, label)
const appendBeforeFaqAr = (value, html, label) => exactReplace(value, '<h2>أسئلة شائعة</h2>', `${html}<h2>أسئلة شائعة</h2>`, label)
const appendBeforeFaqBn = (value, html, label) => exactReplace(value, '<h2>সাধারণ প্রশ্ন</h2>', `${html}<h2>সাধারণ প্রশ্ন</h2>`, label)

const corrected = new Map(requiredIds.map((id) => [id, structuredClone(byId.get(id))]))

// 52: keep the Oman-specific environmental intent and add reliable attribution.
{
  const post = corrected.get(52)
  post.excerpt = 'Practical leather care for Oman’s heat, coastal humidity, dust and parked cars, with cautious cleaning, drying and storage guidance.'
  post.meta_title = 'Leather Care in Oman: Heat and Humidity Guide'
  post.meta_description = 'Protect leather from Oman’s heat, humidity and parked cars with practical guidance for cleaning, natural drying, ventilation and storage.'
  post.content = appendBeforeFaq(post.content,
    '<p><strong>Evidence note:</strong> The <a href="https://www.canada.ca/en/conservation-institute/services/conservation-preservation-publications/canadian-conservation-institute-notes/care-alum-vegetable-mineral-leather.html">Canadian Conservation Institute</a> advises protecting leather from heat, direct light, damp conditions and large humidity changes. Its conservation ranges are useful context, not a product guarantee; always follow the care instructions for your item.</p>',
    '52 English FAQ')
  post.content_ar = appendBeforeFaqAr(post.content_ar,
    '<p><strong>ملاحظة مصدر:</strong> توصي <a href="https://www.canada.ca/en/conservation-institute/services/conservation-preservation-publications/canadian-conservation-institute-notes/care-alum-vegetable-mineral-leather.html">المؤسسة الكندية للحفظ</a> بحماية الجلد من الحرارة والضوء المباشر والرطوبة العالية والتقلبات الكبيرة. هذه إرشادات عامة للحفظ وليست ضماناً لمنتج محدد؛ اتبع دائماً تعليمات العناية الخاصة بقطعتك.</p>',
    '52 Arabic FAQ')
  post.content_bn = appendBeforeFaqBn(post.content_bn,
    '<p><strong>তথ্যসূত্র:</strong> <a href="https://www.canada.ca/en/conservation-institute/services/conservation-preservation-publications/canadian-conservation-institute-notes/care-alum-vegetable-mineral-leather.html">Canadian Conservation Institute</a> লেদারকে অতিরিক্ত তাপ, সরাসরি আলো, স্যাঁতসেঁতে পরিবেশ ও বড় আর্দ্রতার পরিবর্তন থেকে রক্ষার পরামর্শ দেয়। এগুলো সাধারণ সংরক্ষণ নির্দেশনা, নির্দিষ্ট পণ্যের নিশ্চয়তা নয়; নিজের পণ্যের care instructions অনুসরণ করুন।</p><p>বর্তমান <a href="/collections/wallets?lang=bn">লেদার ওয়ালেট</a> ও <a href="/collections/bags?lang=bn">লেদার ব্যাগ</a> দেখুন এবং ফিনিশ সম্পর্কে নিশ্চিত না হলে কোনো treatment ব্যবহারের আগে পরামর্শ নিন।</p>',
    '52 Bangla FAQ')
}

// 53: correct the mismatched catalogue anchor and make finish-dependence explicit.
{
  const post = corrected.get(53)
  post.content = exactReplace(
    post.content,
    '>Vintage Tan Oil Pull-Up Bifold Wallet</a>',
    '>Handmade Mustard Oil Pull-Up Leather Pin Wallet</a>',
    '53 product anchor',
  )
  post.content = exactReplace(
    post.content,
    'The exact outcome depends on the hide, tanning method, dye, oils, waxes, protective finish, use and care.',
    'The exact outcome depends on the hide, tanning method, dye, oils, waxes, protective finish, use and care. Patina should therefore be described as finish-dependent rather than promised for every full-grain item.',
    '53 finish qualification',
  )
  post.meta_description = 'Learn how leather patina forms, which finishes show it clearly, and how to distinguish natural ageing from dirt, mould, cracking and damage.'
  post.content_ar = appendBeforeFaqAr(post.content_ar,
    '<h2>جلود قد تُظهر تغيراً أقل</h2><p>قد تحافظ الأسطح ذات الصبغة الكثيفة أو الحماية القوية على مظهر أكثر تجانساً. وهذا ليس دليلاً تلقائياً على جودة أقل؛ فالعتق يعتمد على الدباغة واللون والتشطيب وطريقة الاستخدام.</p>',
    '53 Arabic FAQ')
  post.content_bn = appendBeforeFaqBn(post.content_bn,
    '<h2>যেসব লেদারে পরিবর্তন কম দেখা যেতে পারে</h2><p>ঘন pigment বা শক্ত protective finish থাকা পৃষ্ঠ অনেক দিন তুলনামূলক সমান দেখাতে পারে। এটি কম মানের প্রমাণ নয়; patina ট্যানিং, রং, finish ও ব্যবহারের ওপর নির্ভর করে।</p>',
    '53 Bangla FAQ')
}

// 54: own gift-discovery intent without unsupported “best” ranking and reduce link density.
{
  const post = corrected.get(54)
  post.title = 'Leather Gift Ideas for Men in Oman: A Practical Guide'
  post.title_ar = 'أفكار هدايا جلدية للرجال في عُمان: دليل عملي'
  post.title_bn = 'ওমানে পুরুষদের জন্য লেদার উপহারের ব্যবহারিক গাইড'
  post.meta_title = 'Leather Gift Ideas for Men in Oman | Practical Guide'
  post.meta_description = 'Compare practical leather gift ideas for men in Oman, from wallets and card holders to belts, passport holders and desk accessories.'
  post.meta_title_ar = 'أفكار هدايا جلدية للرجال في عُمان | دليل عملي'
  post.meta_description_ar = 'قارن أفكار هدايا جلدية عملية للرجال في عُمان، من المحافظ وحوامل البطاقات إلى الأحزمة وحوامل الجواز وإكسسوارات المكتب.'
  post.meta_title_bn = 'ওমানে পুরুষদের লেদার উপহার | ব্যবহারিক গাইড'
  post.meta_description_bn = 'ওমানে পুরুষদের জন্য ওয়ালেট, কার্ড হোল্ডার, বেল্ট, পাসপোর্ট হোল্ডার ও ডেস্ক অ্যাকসেসরির ব্যবহারিক ধারণা তুলনা করুন।'
  const linksToDeEmphasise = [
    'handmade-brown-ocean-blue-leather-mini-bifold-card-holder',
    'full-grain-leather-passport-holder',
    'brown-full-grain-leather-valet-tray-desktop-organizer',
    'vegetable-tanned-leather-single-fountain-pen-sleeve',
  ]
  for (const slug of linksToDeEmphasise) {
    post.content = post.content.replace(new RegExp(`<a href="/product/${slug}">([^<]+)</a>`, 'g'), '$1')
  }
  post.content = exactReplace(
    post.content,
    'The best choice is not always the largest or most expensive item.',
    'A useful choice is not necessarily the largest or most expensive item.',
    '54 unsupported ranking tone',
  )
  post.content_ar = appendBeforeFaqAr(post.content_ar,
    '<h2>منظم سفر عملي</h2><p>قد يناسب منظم أدوات النظافة أو التقنية المسافر في عطلة قصيرة أو رحلة عمل. تصفح <a href="/collections/accessories?lang=ar">الإكسسوارات الحالية</a> وقارن الأبعاد بما يحمله الشخص فعلياً.</p>',
    '54 Arabic FAQ')
  post.content_bn = appendBeforeFaqBn(post.content_bn,
    '<h2>ব্যবহারিক ট্রাভেল অর্গানাইজার</h2><p>Toiletry বা technology organizer ব্যবসায়িক ও স্বল্প ভ্রমণে উপযোগী হতে পারে। <a href="/collections/accessories?lang=bn">বর্তমান অ্যাকসেসরি</a> দেখে ব্যবহারকারীর প্রয়োজনের সঙ্গে মাপ তুলনা করুন।</p>',
    '54 Bangla FAQ')
}

// 74: make this the commercial catalogue-comparison hub, not a size or airline guide.
{
  const post = corrected.get(74)
  post.title = 'Leather Duffel Bags for Men in Oman: How to Compare'
  post.title_ar = 'حقائب دفل جلدية للرجال في عُمان: كيف تقارن بينها؟'
  post.title_bn = 'ওমানে পুরুষদের লেদার ডাফল ব্যাগ: কীভাবে তুলনা করবেন'
  post.meta_title = 'Leather Duffel Bags for Men in Oman | Comparison'
  post.meta_description = 'Compare men’s leather duffel bags in Oman by verified dimensions, empty weight, opening, compartments, carry options and intended use.'
  post.meta_title_ar = 'مقارنة حقائب الدفل الجلدية للرجال في عُمان'
  post.meta_description_ar = 'قارن حقائب الدفل الجلدية للرجال في عُمان حسب الأبعاد الموثقة والوزن والفتحة والجيوب وخيارات الحمل والاستخدام.'
  post.meta_title_bn = 'ওমানে পুরুষদের লেদার ডাফল ব্যাগ তুলনা'
  post.meta_description_bn = 'ওমানে পুরুষদের লেদার ডাফল ব্যাগের যাচাই করা মাপ, খালি ওজন, opening, compartments, carry options ও ব্যবহার তুলনা করুন।'
  post.content = exactReplace(
    post.content,
    'The best leather duffel bag is the one that fits your routine, not simply the largest or most expensive option.',
    'A useful leather duffel comparison starts with your routine, not a universal “best” label or the largest option.',
    '74 introduction',
  )
  post.content = exactReplace(
    post.content,
    '<h2>A dedicated gym option</h2><p>If the main purpose is training, prioritize separation and cleaning habits. The <a href="/product/brown-full-grain-cowhide-leather-gym-duffel-bag">Brown Cowhide Leather Gym Duffel</a> is listed with a roomy format. Do not leave damp clothing or towels sealed inside any leather bag; unpack promptly and let both the contents and bag air naturally.</p>',
    '<h2>When the main use is the gym</h2><p>For training, prioritise a suitable opening, comfortable carry and a routine for separating damp items. The <a href="/product/brown-full-grain-cowhide-leather-gym-duffel-bag">Brown Full-Grain Cowhide Leather Gym Duffel</a> is the catalogue’s purpose-specific example. Detailed moisture and cleaning guidance belongs in the dedicated gym-bag guide; here, the key comparison is whether the layout matches your routine.</p>',
    '74 gym differentiation',
  )
  post.content = exactReplace(
    post.content,
    'Oman Air currently publishes cabin-bag limits, but allowances can change and other airlines or tickets may differ.',
    '<a href="https://services.omanair.com/om/en/thing-to-note">Oman Air currently publishes cabin-bag limits</a>, but allowances can change and other airlines or tickets may differ.',
    '74 Oman Air source',
  )
}

// 75: retain species comparison while strengthening the processing/construction boundary.
{
  const post = corrected.get(75)
  post.excerpt = 'A careful comparison of buffalo leather and cowhide grain, finish and use—without treating either species as automatically stronger or better.'
  post.meta_title = 'Buffalo Leather vs Cowhide: Practical Differences'
  post.meta_description = 'Compare buffalo leather and cowhide grain and finish, and learn why tanning, thickness, construction and care matter more than species alone.'
  post.content = exactReplace(
    post.content,
    'Technical identification references describe water-buffalo grain as having larger, deeper and less densely distributed pores than cowhide.',
    'A <a href="https://www.customs.go.jp/ccl_search/e_analysis_search/a_404_e.pdf">Japan Customs leather-analysis reference</a> describes visible pore-pattern differences between water-buffalo hide and cowhide.',
    '75 technical source',
  )
  post.content = exactReplace(
    post.content,
    '<h2>Which should you choose?</h2>',
    '<h2>Choose by the finished bag, not species alone</h2>',
    '75 decision heading',
  )
  post.content_ar = appendBeforeFaqAr(post.content_ar,
    '<p><strong>قاعدة المقارنة:</strong> لا يحدد نوع الحيوان وحده السماكة أو النعومة أو المتانة. تؤثر الدباغة والسماكة والتشطيب والخياطة والتعزيز والمعدّات في أداء الحقيبة النهائية.</p>',
    '75 Arabic FAQ')
  post.content_bn = appendBeforeFaqBn(post.content_bn,
    '<p><strong>তুলনার মূল নিয়ম:</strong> শুধু প্রাণীর ধরন thickness, softness বা durability নির্ধারণ করে না। Tanning, thickness, finish, stitching, reinforcement ও hardware শেষ ব্যাগের performance-এ গুরুত্বপূর্ণ।</p>',
    '75 Bangla FAQ')
}

// 76: own trip-length and format taxonomy; keep airline compliance in the existing carry-on article.
{
  const post = corrected.get(76)
  post.title = 'Leather Travel Bag Sizes Explained: Choose by Trip Length'
  post.title_ar = 'شرح مقاسات حقائب السفر الجلدية حسب مدة الرحلة'
  post.title_bn = 'ভ্রমণের সময় অনুযায়ী লেদার ট্রাভেল ব্যাগের মাপ'
  post.meta_title = 'Leather Travel Bag Sizes by Trip Length | Guide'
  post.meta_description = 'Compare day bags, overnight bags, weekenders and duffels by trip length, external dimensions, packing style and transport needs.'
  post.meta_title_ar = 'مقاسات حقائب السفر الجلدية حسب مدة الرحلة'
  post.meta_description_ar = 'قارن الحقيبة اليومية وحقيبة الليلة والويكندر والدفل حسب مدة الرحلة والأبعاد الخارجية وطريقة التوضيب والنقل.'
  post.meta_title_bn = 'ভ্রমণের সময় অনুযায়ী লেদার ট্রাভেল ব্যাগের মাপ'
  post.meta_description_bn = 'Trip length, বাইরের মাপ, packing style ও transport অনুযায়ী day bag, overnight bag, weekender ও duffel তুলনা করুন।'
  post.content = exactReplace(
    post.content,
    '<h2>Match the bag to the journey</h2>',
    '<h2>Choose the format by trip length and packing list</h2>',
    '76 intent heading',
  )
}

// 77: own road-trip/hotel-short-stay intent rather than general size comparison.
{
  const post = corrected.get(77)
  post.title = 'Leather Weekender Bags for Road Trips and Short Stays'
  post.title_ar = 'حقائب ويكندر جلدية للرحلات البرية والإقامات القصيرة'
  post.title_bn = 'রোড ট্রিপ ও স্বল্প থাকার জন্য লেদার উইকএন্ডার ব্যাগ'
  post.meta_title = 'Leather Weekender Bags for Short Trips | Oman'
  post.meta_description = 'Plan a short road trip or hotel stay with a leather weekender: choose from your packing list, avoid overfilling and care for it after travel.'
  post.meta_title_ar = 'حقائب ويكندر جلدية للرحلات القصيرة في عُمان'
  post.meta_description_ar = 'خطط لرحلة برية أو إقامة قصيرة بحقيبة ويكندر جلدية، واخترها حسب أغراضك وتجنب الحشو الزائد واعتن بها بعد العودة.'
  post.meta_title_bn = 'স্বল্প ভ্রমণে লেদার উইকএন্ডার ব্যাগ | ওমান'
  post.meta_description_bn = 'রোড ট্রিপ বা স্বল্প hotel stay-এর জন্য packing list অনুযায়ী leather weekender বাছাই, pack ও travel-এর পর care করুন।'
  post.content = exactReplace(
    post.content,
    'For an overnight stay or a short break, a full suitcase can feel excessive while a day bag may be too small.',
    'For a road trip or short hotel stay, a full suitcase can feel excessive while a day bag may be too small.',
    '77 short-trip boundary',
  )
  post.content = exactReplace(
    post.content,
    '<h2>Choose size by your real packing list</h2>',
    '<h2>Start with a two-night packing list</h2>',
    '77 packing intent heading',
  )
}

// 78: own gym function and moisture-care intent; avoid general duffel comparison.
{
  const post = corrected.get(78)
  post.title = 'Leather Gym Bags: Function, Moisture Care and Durability'
  post.title_ar = 'حقائب النادي الجلدية: الوظيفة والعناية بالرطوبة والمتانة'
  post.title_bn = 'লেদার জিম ব্যাগ: ব্যবহার, আর্দ্রতার যত্ন ও স্থায়িত্ব'
  post.meta_title = 'Leather Gym Bags: Function, Care and Durability'
  post.meta_description = 'Choose a leather gym bag by opening, capacity and carry comfort, then manage damp kit correctly and understand what affects durability.'
  post.meta_title_ar = 'حقائب النادي الجلدية: الوظيفة والعناية والمتانة'
  post.meta_description_ar = 'اختر حقيبة النادي الجلدية حسب الفتحة والسعة وراحة الحمل، وتعلم التعامل مع الأغراض الرطبة والعوامل التي تؤثر في المتانة.'
  post.meta_title_bn = 'লেদার জিম ব্যাগ: ব্যবহার, যত্ন ও স্থায়িত্ব'
  post.meta_description_bn = 'Opening, capacity ও carry comfort অনুযায়ী leather gym bag বাছুন এবং damp kit, care ও durability-এর বাস্তব বিষয়গুলো বুঝুন।'
  post.content = exactReplace(
    post.content,
    '<h2>Choose capacity from your routine</h2>',
    '<h2>Choose capacity from your training routine</h2>',
    '78 gym intent heading',
  )
  post.content = exactReplace(
    post.content,
    'It can when the layout matches your routine.',
    'It may work when the layout matches your routine, but a gym-focused bag should first handle training essentials and moisture habits safely.',
    '78 multifunction qualification',
  )
}

const fields = [
  'title', 'slug', 'excerpt', 'content',
  'title_ar', 'excerpt_ar', 'content_ar',
  'title_bn', 'excerpt_bn', 'content_bn',
  'category', 'author', 'read_time', 'tags', 'is_published',
  'featured_image_alt',
  'meta_title', 'meta_description',
  'meta_title_ar', 'meta_description_ar',
  'meta_title_bn', 'meta_description_bn',
]

fs.mkdirSync(outputDir, { recursive: true })

for (const id of requiredIds) {
  const post = corrected.get(id)
  const payload = Object.fromEntries(fields.map((field) => [field, post[field]]))
  payload.is_published = false
  payload.featured_image_alt = ''
  const filename = `${id}-${post.slug}.json`
  fs.writeFileSync(path.join(outputDir, filename), `${JSON.stringify(payload, null, 2)}\n`)
}

console.log(`Generated ${requiredIds.length} corrected JSON files.`)
