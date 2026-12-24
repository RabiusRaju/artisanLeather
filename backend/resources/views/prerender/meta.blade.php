@php
    $language = $language ?? 'en';
    $direction = $direction ?? ($language === 'ar' ? 'rtl' : 'ltr');
    $fullTitle = preg_match('/artisan leather|أرتيزان ليذر/iu', $title) ? $title : $title.' | Artisan Leather';
    $localizedPath = fn (string $path) => $path.($language === 'ar' ? (str_contains($path, '?') ? '&lang=ar' : '?lang=ar') : '');
@endphp
<!doctype html>
<html lang="{{ $language }}" dir="{{ $direction }}">
<head>
    @if (!empty($noIndex))
    <meta name="robots" content="noindex,nofollow" />
    @endif
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>{{ $fullTitle }}</title>
    <meta name="description" content="{{ $description }}" />
    <link rel="canonical" href="{{ $url }}" />
    @foreach (($alternates ?? []) as $alternateLanguage => $alternateUrl)
    <link rel="alternate" hreflang="{{ $alternateLanguage }}" href="{{ $alternateUrl }}" />
    @endforeach
    @if (!empty($schema))
    <script type="application/ld+json">{!! $schema !!}</script>
    @endif
    @if (!empty($extraSchema))
    <script type="application/ld+json">{!! $extraSchema !!}</script>
    @endif
    @foreach (($extraSchemas ?? []) as $additionalSchema)
    <script type="application/ld+json">{!! $additionalSchema !!}</script>
    @endforeach
    <meta property="og:type" content="{{ $type }}" />
    <meta property="og:site_name" content="Artisan Leather" />
    <meta property="og:title" content="{{ $fullTitle }}" />
    <meta property="og:description" content="{{ $description }}" />
    @if (!empty($image))<meta property="og:image" content="{{ $image }}" />@endif
    @if (!empty($image) && !empty($coverAlt))
    <meta property="og:image:alt" content="{{ $coverAlt }}" />
    <meta name="twitter:image:alt" content="{{ $coverAlt }}" />
    @endif
    <meta property="og:url" content="{{ $url }}" />
    <meta property="og:locale" content="{{ $language === 'ar' ? 'ar_OM' : 'en_OM' }}" />
    <meta name="twitter:card" content="summary_large_image" />
    <meta name="twitter:title" content="{{ $fullTitle }}" />
    <meta name="twitter:description" content="{{ $description }}" />
    @if (!empty($image))<meta name="twitter:image" content="{{ $image }}" />@endif
</head>
<body>
    <header>
        <a href="{{ $localizedPath('/') }}">Artisan Leather</a>
        <nav aria-label="{{ $language === 'ar' ? 'التنقل الرئيسي' : 'Main navigation' }}">
            <a href="{{ $localizedPath('/collections') }}">{{ $language === 'ar' ? 'المجموعات' : 'Collections' }}</a>
            <a href="{{ $localizedPath('/collections/wallets') }}">{{ $language === 'ar' ? 'المحافظ' : 'Wallets' }}</a>
            <a href="{{ $localizedPath('/collections/bags') }}">{{ $language === 'ar' ? 'الحقائب' : 'Bags' }}</a>
            <a href="{{ $localizedPath('/collections/belts') }}">{{ $language === 'ar' ? 'الأحزمة' : 'Belts' }}</a>
            <a href="{{ $localizedPath('/collections/accessories') }}">{{ $language === 'ar' ? 'الإكسسوارات' : 'Accessories' }}</a>
            <a href="{{ $localizedPath('/blog') }}">{{ $language === 'ar' ? 'مجلة الجلود' : 'Leather Journal' }}</a>
            <a href="{{ $localizedPath('/about') }}">{{ $language === 'ar' ? 'قصتنا' : 'Our Story' }}</a>
            <a href="{{ $localizedPath('/contact') }}">{{ $language === 'ar' ? 'تواصل معنا' : 'Contact' }}</a>
        </nav>
    </header>
    <main>
        @if (!empty($breadcrumbs))
        <nav aria-label="{{ $language === 'ar' ? 'مسار التنقل' : 'Breadcrumb' }}"><ol>
            @foreach ($breadcrumbs as $breadcrumb)<li><a href="{{ $breadcrumb['url'] }}">{{ $breadcrumb['name'] }}</a></li>@endforeach
        </ol></nav>
        @endif
        <h1>{{ $title }}</h1>
        @if (!empty($coverAlt) && !empty($image))
            <img src="{{ $image }}" alt="{{ $coverAlt }}" />
        @endif
        @if (!empty($guide))<p>{{ $guide }}</p>@endif
        @foreach ($guides ?? [] as $guideLink)
            @if (preg_match('~^/blog/[a-z0-9-]+$~D', $guideLink['url'] ?? ''))
                <a href="{{ $localizedPath($guideLink['url']) }}">{{ $language === 'ar' && filled($guideLink['label_ar'] ?? null) ? $guideLink['label_ar'] : $guideLink['label'] }}</a>
            @endif
        @endforeach
        <p>{{ $description }}</p>
        @if (!empty($price) || !empty($availability))
        <dl>
            @if (!empty($price))<dt>{{ $language === 'ar' ? 'السعر' : 'Price' }}</dt><dd>{{ $price }}</dd>@endif
            @if (!empty($availability))<dt>{{ $language === 'ar' ? 'التوفر' : 'Availability' }}</dt><dd>{{ $availability }}</dd>@endif
        </dl>
        @endif
        @if (!empty($images))
        <section aria-label="{{ $language === 'ar' ? 'صور المنتج' : 'Product images' }}">
            @foreach ($images as $productImage)<img src="{{ $productImage['url'] }}" alt="{{ $productImage['alt'] }}" />@endforeach
        </section>
        @endif
        @if (!empty($bodyHtml))
        <article>{!! $bodyHtml !!}</article>
        @elseif (!empty($bodyContent))
        <div>{{ $bodyContent }}</div>
        @endif
        @if (!empty($details))
        <section><h2>{{ $language === 'ar' ? 'التفاصيل' : 'Details' }}</h2><ul>@foreach ($details as $detail)<li>{{ $detail }}</li>@endforeach</ul></section>
        @endif
        @if (!empty($specifications))
        <section><h2>{{ $language === 'ar' ? 'المواصفات' : 'Specifications' }}</h2><dl>
            @foreach ($specifications as $specification)<dt>{{ $specification['label'] }}</dt><dd>{{ $specification['value'] }}</dd>@endforeach
        </dl></section>
        @endif
        @if (!empty($faqs))
        <section><h2>{{ $language === 'ar' ? 'الأسئلة الشائعة' : 'Frequently asked questions' }}</h2>
            @foreach ($faqs as $faq)<h3>{{ $faq['question'] }}</h3><div>{!! $faq['answer'] !!}</div>@endforeach
        </section>
        @endif
        @if (!empty($products))
        <section><h2>{{ $productListTitle ?? ($language === 'ar' ? 'المنتجات' : 'Products') }}</h2><ul>
            @foreach ($products as $product)
            <li><a href="{{ $product['url'] }}">@if (!empty($product['image']))<img src="{{ $product['image'] }}" alt="{{ $product['imageAlt'] }}" />@endif<span>{{ $product['name'] }}</span></a> <span>{{ $product['price'] }}</span> <span>{{ $product['availability'] }}</span></li>
            @endforeach
        </ul></section>
        @endif
        @if (!empty($articles))
        <section><h2>{{ $language === 'ar' ? 'أدلة من مجلة الجلود' : 'Leather Journal guides' }}</h2><ul>
            @foreach ($articles as $article)<li><a href="{{ $article['url'] }}">{{ $article['title'] }}</a>@if (!empty($article['excerpt']))<p>{{ $article['excerpt'] }}</p>@endif</li>@endforeach
        </ul></section>
        @endif
    </main>
    <footer>
        <a href="{{ $localizedPath('/privacy') }}">{{ $language === 'ar' ? 'سياسة الخصوصية' : 'Privacy Policy' }}</a>
        <a href="{{ $localizedPath('/terms') }}">{{ $language === 'ar' ? 'شروط الخدمة' : 'Terms of Service' }}</a>
        <a href="{{ $localizedPath('/returns') }}">{{ $language === 'ar' ? 'الإرجاع والاستبدال' : 'Returns & Exchanges' }}</a>
    </footer>
</body>
</html>
