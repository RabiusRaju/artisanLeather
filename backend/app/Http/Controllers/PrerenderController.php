<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\LegalPage;
use App\Models\Post;
use App\Models\Product;
use App\Models\ProductShareLink;
use App\Models\Setting;
use App\Models\Survey;
use Illuminate\Http\Request;

class PrerenderController extends Controller
{
    private const SITE_URL = 'https://artisanleatherom.com';

    private function language(Request $request, bool $allowBangla = false): string
    {
        $supported = $allowBangla ? ['ar', 'bn'] : ['ar'];

        return in_array($request->query('lang'), $supported, true)
            ? $request->query('lang')
            : 'en';
    }

    private function localizedUrls(string $path, string $language, array $query = []): array
    {
        unset($query['lang']);
        $english = self::SITE_URL.$path.($query ? '?'.http_build_query($query) : '');
        $arabicQuery = [...$query, 'lang' => 'ar'];
        $arabic = self::SITE_URL.$path.'?'.http_build_query($arabicQuery);

        return [
            'url' => $language === 'ar' ? $arabic : $english,
            'alternates' => [
                'en' => $english,
                'ar' => $arabic,
                'x-default' => $english,
            ],
        ];
    }

    private function commonViewData(string $path, string $language, array $query = []): array
    {
        $localized = $this->localizedUrls($path, $language, $query);

        return [
            ...$localized,
            'language' => $language,
            'direction' => $language === 'ar' ? 'rtl' : 'ltr',
        ];
    }

    private function breadcrumbSchema(array $breadcrumbs): string
    {
        return json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => collect($breadcrumbs)->values()->map(fn (array $breadcrumb, int $index) => [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $breadcrumb['name'],
                'item' => $breadcrumb['url'],
            ])->all(),
        ]);
    }

    private function productCards($products, bool $isArabic): array
    {
        return $products->map(function (Product $product) use ($isArabic): array {
            $image = $product->images->first();
            $imageUrl = $image?->url
                ? (str_starts_with($image->url, 'http') ? $image->url : asset('storage/'.$image->url))
                : null;

            return [
                'name' => $isArabic && filled($product->name_ar) ? $product->name_ar : $product->name,
                'url' => self::SITE_URL.'/product/'.$product->slug.($isArabic ? '?lang=ar' : ''),
                'price' => $product->displayPrice()===null ? null : number_format($product->displayPrice(), 3, '.', '').' OMR',
                'availability' => $product->jacket && !$product->in_stock ? null : match ($product->cta_type ?? 'add_to_cart') {
                    'pre_order' => $isArabic ? 'بالطلب المسبق' : 'Pre-order',
                    'sold_out' => $isArabic ? 'غير متوفر' : 'Out of stock',
                    default => $product->in_stock
                        ? ($isArabic ? 'متوفر' : 'In stock')
                        : ($isArabic ? 'غير متوفر' : 'Out of stock'),
                },
                'image' => $imageUrl,
                'imageAlt' => $image?->alt_text ?: ($isArabic && filled($product->name_ar) ? $product->name_ar : $product->name),
            ];
        })->all();
    }

    // Social/search crawlers that don't execute JavaScript — they only ever see
    // raw server HTML. The Caddy front server should route requests with these
    // user agents to these endpoints instead of the static SPA, so each page
    // gets its own correct title/description/image instead of the homepage's.
    public static function isBot(Request $request): bool
    {
        $ua = (string) $request->userAgent();
        if ($ua === '') {
            return false;
        }

        $bots = [
            'facebookexternalhit', 'Facebot', 'Twitterbot', 'LinkedInBot',
            'WhatsApp', 'TelegramBot', 'Slackbot', 'Discordbot', 'Pinterest',
            'vkShare', 'SkypeUriPreview', 'Googlebot', 'bingbot', 'Applebot', 'OAI-SearchBot', 'ChatGPT-User', 'Claude-SearchBot', 'PerplexityBot',
        ];

        foreach ($bots as $bot) {
            if (stripos($ua, $bot) !== false) {
                return true;
            }
        }

        return false;
    }

    // GET /prerender/blog  (listing page)
    public function blogIndex(Request $request)
    {
        $language = $this->language($request);
        $isArabic = $language === 'ar';
        $urls = $this->commonViewData('/blog', $language);

        if (! self::isBot($request)) {
            return redirect($urls['url']);
        }

        $posts = Post::published()->latest('published_at')->get();

        return view('prerender.meta', [
            ...$urls,
            'title' => $isArabic ? 'مجلة الجلود — أدلة العناية ونصائح الأناقة' : 'The Leather Journal — Care Guides & Style Tips',
            'description' => $isArabic ? 'أدلة عملية للعناية بالجلد ونصائح لاختيار المنتجات الجلدية من آرتيزان ليذر في عُمان.' : 'Practical leather care guides, buying advice and stories from Artisan Leather, an Oman-based leather goods brand.',
            'image' => 'https://artisanleatherom.com/og-image.jpg',
            'type' => 'website',
            'articles' => $posts->map(fn (Post $post) => [
                'title' => $isArabic && filled($post->title_ar) ? $post->title_ar : $post->title,
                'excerpt' => $isArabic && filled($post->excerpt_ar) ? $post->excerpt_ar : $post->excerpt,
                'url' => self::SITE_URL.'/blog/'.$post->slug.($isArabic ? '?lang=ar' : ''),
            ])->all(),
        ]);
    }

    // GET /prerender/track
    public function track(Request $request)
    {
        $language = $this->language($request);
        $isArabic = $language === 'ar';
        $urls = $this->commonViewData('/track', $language);

        if (! self::isBot($request)) {
            return redirect($urls['url']);
        }

        return view('prerender.meta', [
            ...$urls,
            'title' => $isArabic ? 'تتبع طلبك' : 'Track Your Order',
            'description' => $isArabic ? 'تابع حالة طلبك من آرتيزان ليذر.' : 'Track your Artisan Leather order status.',
            'image' => 'https://artisanleatherom.com/og-image.jpg',
            'type' => 'website',
        ]);
    }

    // GET /prerender/blog/{slug}
    public function blogPost(Request $request, string $slug)
    {
        $language = $this->language($request);
        $isArabic = $language === 'ar';
        $isBangla = $language === 'bn';
        $urls = $this->commonViewData("/blog/{$slug}", $language);

        // Defence in depth: if a human reaches this route directly (Caddy
        // misconfigured, or someone shared this URL), send them straight to
        // the real SPA page instead of showing the bare meta-only HTML.
        if (! self::isBot($request)) {
            return redirect($urls['url']);
        }

        $post = Post::published()->where('slug', $slug)->firstOrFail();

        $image = $post->featured_image
            ? (str_starts_with($post->featured_image, 'http') ? $post->featured_image : asset('storage/'.$post->featured_image))
            : null;

        $title = match (true) {
            $isArabic && filled($post->meta_title_ar) => $post->meta_title_ar,
            $isArabic && filled($post->title_ar) => $post->title_ar,
            $isBangla && filled($post->meta_title_bn) => $post->meta_title_bn,
            $isBangla && filled($post->title_bn) => $post->title_bn,
            default => $post->meta_title ?: $post->title,
        };
        $description = match (true) {
            $isArabic && filled($post->meta_description_ar) => $post->meta_description_ar,
            $isArabic && filled($post->excerpt_ar) => $post->excerpt_ar,
            $isBangla && filled($post->meta_description_bn) => $post->meta_description_bn,
            $isBangla && filled($post->excerpt_bn) => $post->excerpt_bn,
            default => $post->meta_description ?: $post->excerpt,
        };
        $content = match (true) {
            $isArabic && filled($post->content_ar) => $post->content_ar,
            $isBangla && filled($post->content_bn) => $post->content_bn,
            default => $post->content ?: $post->excerpt ?: '',
        };

        $schema = json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => ($isArabic ? $post->title_ar : ($isBangla ? $post->title_bn : null)) ?: $post->title,
            'description' => strip_tags($description),
            'image' => $image,
            'datePublished' => $post->published_at?->toIso8601String(),
            'dateModified' => $post->updated_at?->toIso8601String(),
            'author' => ['@type' => 'Organization', 'name' => 'Artisan Leather'],
            'publisher' => [
                '@type' => 'Organization',
                'name' => 'Artisan Leather',
                'logo' => ['@type' => 'ImageObject', 'url' => 'https://artisanleatherom.com/logo.png'],
            ],
        ]);

        return view('prerender.meta', [
            ...$urls,
            'title' => $title,
            'description' => $description,
            'image' => $image,
            'type' => 'article',
            'coverAlt' => ($isArabic ? $post->featured_image_alt_ar : ($isBangla ? $post->featured_image_alt_bn : null)) ?: ($post->featured_image_alt ?: $title),
            'schema' => $schema,
            'extraSchemas' => [$this->breadcrumbSchema([
                ['name' => $isArabic ? 'الرئيسية' : 'Home', 'url' => self::SITE_URL.'/'.($isArabic ? '?lang=ar' : '')],
                ['name' => $isArabic ? 'مجلة الجلود' : 'Leather Journal', 'url' => self::SITE_URL.'/blog'.($isArabic ? '?lang=ar' : '')],
                ['name' => $title, 'url' => $urls['url']],
            ])],
            'bodyHtml' => $this->articleHeadings($content, $slug, $language),
            'breadcrumbs' => [
                ['name' => $isArabic ? 'الرئيسية' : 'Home', 'url' => self::SITE_URL.'/'.($isArabic ? '?lang=ar' : '')],
                ['name' => $isArabic ? 'مجلة الجلود' : 'Leather Journal', 'url' => self::SITE_URL.'/blog'.($isArabic ? '?lang=ar' : '')],
                ['name' => $title, 'url' => $urls['url']],
            ],
        ]);
    }

    private function articleHeadings(string $content, string $slug, string $language): string
    {
        $html = preg_replace('/<(\/?)h1\b/iu', '<$1h2', $content);
        if ($slug === 'how-to-choose-the-best-hardware-for-leather-bags' && $language === 'en') {
            return preg_replace('/<h3(\s[^>]*)?>Introduction<\/h3>/i', '<h2$1>Introduction</h2>', $html, 1);
        }
        if ($slug === 'frequently-asked-questions-about-leather-wallets' && $language === 'ar' && ! preg_match('/<h2\b/i', $html)) {
            return preg_replace('/<(\/?)h3\b/i', '<$1h2', $html);
        }

        return $html;
    }

    public function returns(Request $request)
    {
        return $this->legalPage($request, 'returns');
    }

    public function privacy(Request $request)
    {
        return $this->legalPage($request, 'privacy');
    }

    public function terms(Request $request)
    {
        return $this->legalPage($request, 'terms');
    }

    // GET /prerender/product/{slug}
    public function product(Request $request, string $slug)
    {
        $language = $this->language($request);
        $isArabic = $language === 'ar';
        $urls = $this->commonViewData("/product/{$slug}", $language);

        if (! self::isBot($request)) {
            return redirect($urls['url']);
        }

        $product = Product::with([
            'images',
            'brand',
            'category',
            'colors',
            'details',
            'specifications',
            'faqs',
            'stock',
            'approvedReviews.user',
        ])->where('slug', $slug)->where('is_active', true)->firstOrFail();
        $imagePath = $product->images->first()?->url;
        $image = $imagePath
            ? (str_starts_with($imagePath, 'http') ? $imagePath : asset('storage/'.$imagePath))
            : null;
        $images = $product->images
            ->pluck('url')
            ->filter()
            ->map(fn ($path) => str_starts_with($path, 'http') ? $path : asset('storage/'.$path))
            ->values()
            ->all();

        $title = match (true) {
            $isArabic && filled($product->meta_title_ar) => $product->meta_title_ar,
            $isArabic && filled($product->name_ar) => $product->name_ar,
            default => $product->meta_title ?: $product->name,
        };
        $description = match (true) {
            $isArabic && filled($product->meta_description_ar) => $product->meta_description_ar,
            $isArabic && filled($product->tagline_ar) => $product->tagline_ar,
            default => $product->meta_description ?: $product->tagline,
        };
        $bodyDescription = $isArabic && $product->description_ar ? $product->description_ar : ($product->description ?: $description);
        $brandName = $isArabic && $product->brand?->name_ar ? $product->brand->name_ar : ($product->brand?->name ?? 'Artisan Leather');
        $categoryName = $isArabic && $product->category?->name_ar ? $product->category->name_ar : $product->category?->name;
        $tags = $isArabic && ! empty($product->tags_ar) ? $product->tags_ar : ($product->tags ?? []);
        $availability = match (true) {
            ($product->cta_type ?? 'add_to_cart') === 'pre_order' => 'https://schema.org/PreOrder',
            ($product->cta_type ?? 'add_to_cart') === 'sold_out' => 'https://schema.org/OutOfStock',
            $product->in_stock => 'https://schema.org/InStock',
            default => 'https://schema.org/OutOfStock',
        };

        $schemaData = [
            '@context' => 'https://schema.org/',
            '@type' => 'Product',
            'name' => $isArabic && filled($product->name_ar) ? $product->name_ar : $product->name,
            'description' => strip_tags($bodyDescription),
            'image' => $images ?: ($image ? [$image] : []),
            'sku' => $product->sku ?: null,
            'material' => $isArabic && $product->leather_type_ar ? $product->leather_type_ar : ($product->leather_type ?: $product->material),
            'color' => $product->colors->map(fn ($color) => $isArabic && $color->name_ar ? $color->name_ar : $color->name)->filter()->values()->all(),
            'category' => $categoryName,
            'keywords' => $tags ? implode(', ', $tags) : null,
            'brand' => [
                '@type' => 'Brand',
                'name' => $brandName,
            ],
            'offers' => [
                '@type' => 'Offer',
                'url' => $urls['url'],
                'priceCurrency' => 'OMR',
                'price' => number_format((float) $product->price, 3, '.', ''),
                'availability' => $availability,
                'seller' => ['@type' => 'Organization', 'name' => 'Artisan Leather'],
            ],
        ];

        if ($product->jacket) {
            unset($schemaData['offers']);
            $schemaData['offers'] = collect($product->jacketOptions()['variants'])->filter(fn($row)=>$row['price']>0)->map(fn($row)=>[
                '@type'=>'Offer','sku'=>$row['sku'],'url'=>$urls['url'],'priceCurrency'=>'OMR','price'=>number_format($row['price'],3,'.',''),
                'availability'=>$row['available']?$availability:'https://schema.org/OutOfStock',
            ])->values()->all();
            if (!$schemaData['offers']) unset($schemaData['offers']);
        }
        if ($product->review_count > 0) {
            $schemaData['aggregateRating'] = [
                '@type' => 'AggregateRating',
                'ratingValue' => $product->average_rating,
                'reviewCount' => $product->review_count,
            ];
            $schemaData['review'] = $product->approvedReviews->take(5)->map(fn ($review) => [
                '@type' => 'Review',
                'reviewRating' => [
                    '@type' => 'Rating',
                    'ratingValue' => $review->rating,
                    'bestRating' => 5,
                ],
                'author' => [
                    '@type' => 'Person',
                    'name' => $review->user?->name ?: 'Artisan Leather customer',
                ],
                'name' => $review->title,
                'reviewBody' => $review->comment,
                'datePublished' => $review->created_at?->toDateString(),
            ])->values()->all();
        }

        $schema = json_encode($schemaData);

        $faqSchema = null;
        $faqs = $product->faqs->where('is_active', true)->values();
        if ($faqs->isNotEmpty()) {
            $faqSchema = json_encode([
                '@context' => 'https://schema.org',
                '@type' => 'FAQPage',
                'mainEntity' => $faqs->map(fn ($faq) => [
                    '@type' => 'Question',
                    'name' => $isArabic && $faq->question_ar ? $faq->question_ar : $faq->question,
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => strip_tags($isArabic && $faq->answer_ar ? $faq->answer_ar : $faq->answer),
                    ],
                ])->values()->all(),
            ]);
        }

        $bodyContent = collect([
            $bodyDescription,
            implode(' ', $tags),
            $isArabic && $product->story_body_ar ? $product->story_body_ar : $product->story_body,
            $product->details->map(fn ($detail) => $isArabic && $detail->detail_ar ? $detail->detail_ar : $detail->detail)->join(' '),
            $product->specifications->map(fn ($spec) => ($isArabic && $spec->label_ar ? $spec->label_ar : $spec->label).': '.($isArabic && $spec->value_ar ? $spec->value_ar : $spec->value))->join(' '),
            $faqs->map(fn ($faq) => ($isArabic && $faq->question_ar ? $faq->question_ar : $faq->question).' '.($isArabic && $faq->answer_ar ? $faq->answer_ar : $faq->answer))->join(' '),
        ])->filter()->map(fn ($content) => strip_tags($content))->join(' ');

        $relatedProducts = Product::with(['images', 'stock'])
            ->where('is_active', true)
            ->where('category_id', $product->category_id)
            ->whereKeyNot($product->getKey())
            ->orderBy('sort_order')
            ->limit(4)
            ->get();

        return view('prerender.meta', [
            ...$urls,
            'title' => $title,
            'description' => $description,
            'image' => $image,
            'type' => 'product',
            'schema' => $schema,
            'extraSchema' => $faqSchema,
            'bodyContent' => $bodyContent,
            'price' => $product->displayPrice()===null ? null : number_format($product->displayPrice(), 3, '.', '').' OMR',
            'availability' => $product->jacket && !$product->in_stock ? null : match ($product->cta_type ?? 'add_to_cart') {
                'pre_order' => $isArabic ? 'بالطلب المسبق' : 'Pre-order',
                'sold_out' => $isArabic ? 'غير متوفر' : 'Out of stock',
                default => $product->in_stock ? ($isArabic ? 'متوفر' : 'In stock') : ($isArabic ? 'غير متوفر' : 'Out of stock'),
            },
            'images' => $product->images->map(fn ($productImage) => [
                'url' => str_starts_with($productImage->url, 'http') ? $productImage->url : asset('storage/'.$productImage->url),
                'alt' => $productImage->alt_text ?: ($isArabic && filled($product->name_ar) ? $product->name_ar : $product->name),
            ])->all(),
            'details' => $product->details->map(fn ($detail) => $isArabic && filled($detail->detail_ar) ? $detail->detail_ar : $detail->detail)->filter()->values()->all(),
            'specifications' => $product->specifications->map(fn ($spec) => [
                'label' => $isArabic && filled($spec->label_ar) ? $spec->label_ar : $spec->label,
                'value' => $isArabic && filled($spec->value_ar) ? $spec->value_ar : $spec->value,
            ])->all(),
            'faqs' => $faqs->map(fn ($faq) => [
                'question' => $isArabic && filled($faq->question_ar) ? $faq->question_ar : $faq->question,
                'answer' => $isArabic && filled($faq->answer_ar) ? $faq->answer_ar : $faq->answer,
            ])->all(),
            'products' => $this->productCards($relatedProducts, $isArabic),
            'productListTitle' => $isArabic ? 'منتجات ذات صلة' : 'Related products',
            'breadcrumbs' => [
                ['name' => $isArabic ? 'الرئيسية' : 'Home', 'url' => self::SITE_URL.'/'.($isArabic ? '?lang=ar' : '')],
                ['name' => $categoryName ?: ($isArabic ? 'المجموعات' : 'Collections'), 'url' => self::SITE_URL.'/collections'.($product->category?->slug ? '/'.$product->category->slug : '').($isArabic ? '?lang=ar' : '')],
                ['name' => $isArabic && filled($product->name_ar) ? $product->name_ar : $product->name, 'url' => $urls['url']],
            ],
        ]);
    }

    // GET /prerender/survey/{slug}
    public function survey(Request $request, string $slug)
    {
        $url = "https://artisanleatherom.com/survey/{$slug}";

        if (! self::isBot($request)) {
            return redirect($url);
        }

        $survey = Survey::where('slug', $slug)->firstOrFail();

        // Surveys have no dedicated image field — fall back to the first
        // question's image (if any), otherwise no og:image at all.
        $firstQuestionImage = $survey->questions()->whereNotNull('image_path')->value('image_path');
        $image = $firstQuestionImage ? asset('storage/'.$firstQuestionImage) : null;

        return view('prerender.meta', [
            'title' => $survey->title,
            'description' => $survey->description ?: 'Share your feedback with Artisan Leather — it only takes a minute.',
            'image' => $image,
            'url' => $url,
            'type' => 'website',
        ]);
    }

    // GET /prerender/share/{token}
    public function shareLink(Request $request, string $token)
    {
        $language = $request->query('lang') === 'ar' ? 'ar' : 'en';
        $isArabic = $language === 'ar';
        $url = "https://artisanleatherom.com/share/{$token}?lang={$language}";

        if (! self::isBot($request)) {
            return redirect($url);
        }

        $link = ProductShareLink::where('token', $token)->firstOrFail();
        if ($link->isExpired()) {
            abort(404);
        }

        $products = $link->products();
        $firstProduct = $products->first();
        $imagePath = $firstProduct?->images->first()?->url;
        $image = $imagePath
            ? (str_starts_with($imagePath, 'http') ? $imagePath : asset('storage/'.$imagePath))
            : null;

        $count = $products->count();
        $title = $isArabic && $link->name_ar
            ? $link->name_ar
            : ($link->name ?: ($isArabic ? 'مجموعة مختارة — آرتيزان ليذر' : 'A Curated Selection — Artisan Leather'));
        $description = match (true) {
            $isArabic && $count > 0 => "مجموعة مختارة من {$count} منتج من آرتيزان ليذر.",
            $isArabic => 'مجموعة مختارة من منتجات آرتيزان ليذر.',
            $count > 0 => "A curated selection of {$count} product".($count === 1 ? '' : 's').' from Artisan Leather.',
            default => 'A curated selection of products from Artisan Leather.',
        };

        return view('prerender.meta', [
            'title' => $title,
            'description' => $description,
            'image' => $image,
            'url' => $url,
            'type' => 'website',
        ]);
    }

    // GET /prerender/  (homepage)
    public function home(Request $request)
    {
        $language = $this->language($request);
        $isArabic = $language === 'ar';
        $urls = $this->commonViewData('/', $language);

        if (! self::isBot($request)) {
            return redirect($urls['url']);
        }

        $settings = Setting::pluck('value', 'key');
        $products = Product::with(['images', 'stock'])
            ->where('is_active', true)
            ->where('cta_type', 'add_to_cart')
            ->orderBy('sort_order')
            ->limit(12)
            ->get();
        $posts = Post::published()->latest('published_at')->limit(8)->get();

        return view('prerender.meta', [
            ...$urls,
            'title' => $isArabic
                ? (trim((string) ($settings['homepage.seo.meta_title_ar'] ?? '')) ?: 'محافظ وإكسسوارات جلدية في عُمان | أرتيزان ليذر')
                : (trim((string) ($settings['homepage.seo.meta_title'] ?? '')) ?: 'Leather Wallets & Accessories in Oman | Artisan Leather'),
            'description' => $isArabic
                ? (trim((string) ($settings['homepage.seo.meta_description_ar'] ?? '')) ?: 'اكتشف محافظ وحقائب وأحزمة وإكسسوارات جلدية من أرتيزان ليذر، علامة تجارية مقرها عُمان. راجع صفحة كل منتج لمعرفة التوفر وتفاصيل التوصيل.')
                : (trim((string) ($settings['homepage.seo.meta_description'] ?? '')) ?: 'Explore leather wallets, bags, belts and accessories from Artisan Leather, an Oman-based brand. Check individual product pages for availability and delivery details.'),
            'image' => 'https://artisanleatherom.com/og-image.jpg',
            'type' => 'website',
            'products' => $this->productCards($products, $isArabic),
            'productListTitle' => $isArabic ? 'منتجات متوفرة' : 'Available products',
            'articles' => $posts->map(fn (Post $post) => [
                'title' => $isArabic && filled($post->title_ar) ? $post->title_ar : $post->title,
                'excerpt' => $isArabic && filled($post->excerpt_ar) ? $post->excerpt_ar : $post->excerpt,
                'url' => self::SITE_URL.'/blog/'.$post->slug.($isArabic ? '?lang=ar' : ''),
            ])->all(),
        ]);
    }

    // GET /prerender/about
    public function about(Request $request)
    {
        $language = $this->language($request);
        $isArabic = $language === 'ar';
        $urls = $this->commonViewData('/about', $language);

        if (! self::isBot($request)) {
            return redirect($urls['url']);
        }

        $settings = Setting::pluck('value', 'key');

        return view('prerender.meta', [
            ...$urls,
            'title' => $isArabic
                ? ($settings['about.seo.meta_title_ar'] ?? 'قصتنا — أرتيزان ليذر')
                : ($settings['about.seo.meta_title'] ?? 'Our Story — Artisan Leather'),
            'description' => $isArabic
                ? ($settings['about.seo.meta_description_ar'] ?? 'تعرف على آرتيزان ليذر، علامة تجارية للمنتجات الجلدية مقرها عُمان، تركز على الخامات الطبيعية ومعلومات المنتجات الموثقة والتصميم الخالد.')
                : ($settings['about.seo.meta_description'] ?? 'Learn about Artisan Leather, an Oman-based leather goods brand focused on genuine materials, verified product information and timeless design.'),
            'image' => 'https://artisanleatherom.com/og-image.jpg',
            'type' => 'website',
            'bodyContent' => $isArabic
                ? collect([$settings['about.story.p1_ar'] ?? null, $settings['about.story.p2_ar'] ?? null, $settings['about.story.p3_ar'] ?? null])->filter()->join(' ')
                : collect([$settings['about.story.p1'] ?? null, $settings['about.story.p2'] ?? null, $settings['about.story.p3'] ?? null])->filter()->join(' '),
        ]);
    }

    // GET /prerender/contact
    public function contact(Request $request)
    {
        $language = $this->language($request);
        $isArabic = $language === 'ar';
        $urls = $this->commonViewData('/contact', $language);

        if (! self::isBot($request)) {
            return redirect($urls['url']);
        }

        return view('prerender.meta', [
            ...$urls,
            'title' => $isArabic ? 'تواصل معنا — مسقط، عُمان' : 'Contact Us — Muscat, Oman',
            'description' => $isArabic ? 'تواصل مع آرتيزان ليذر عبر واتساب أو البريد الإلكتروني أو نموذج التواصل. علامة تجارية مقرها مسقط، عُمان.' : 'Contact Artisan Leather via WhatsApp, email or our online form. We are based in Muscat, Oman.',
            'image' => 'https://artisanleatherom.com/og-image.jpg',
            'type' => 'website',
        ]);
    }

    // GET /prerender/collections/{category?}
    public function collections(Request $request, ?string $category = null)
    {
        $language = $this->language($request);
        $isArabic = $language === 'ar';
        $path = '/collections'.($category ? "/{$category}" : '');
        $brandSlug = $request->query('brand');
        $urls = $brandSlug
            ? [
                'url' => self::SITE_URL.$path.'?'.http_build_query(['brand' => $brandSlug]),
                'alternates' => [],
                'language' => $language,
                'direction' => $isArabic ? 'rtl' : 'ltr',
            ]
            : $this->commonViewData($path, $language);

        if (! self::isBot($request)) {
            return redirect($urls['url']);
        }

        $activeBrand = $brandSlug ? Brand::where('slug', $brandSlug)->where('is_active', true)->first() : null;
        $activeCategory = $category
            ? Category::where('slug', $category)->where('is_active', true)->first()
            : null;

        if (($category && ! $activeCategory) || ($brandSlug && ! $activeBrand)) {
            abort(404);
        }

        $productQuery = Product::with('images')->where('is_active', true);
        if ($activeBrand) {
            $productQuery->where('brand_id', $activeBrand->id);
        } elseif ($activeCategory) {
            $productQuery->where('category_id', $activeCategory->id);
        }
        $products = $productQuery->with('stock')->orderBy('sort_order')->get();
        $imagePath = $activeCategory?->image ?: $products->first()?->images->first()?->url;
        $image = $imagePath
            ? (str_starts_with($imagePath, 'http') ? $imagePath : asset('storage/'.$imagePath))
            : 'https://artisanleatherom.com/og-image.jpg';

        if ($activeBrand) {
            $title = "{$activeBrand->name} — Handcrafted Leather";
            $description = "Shop {$activeBrand->name} — genuine leather goods selected by Artisan Leather, an Oman-based leather goods brand.";
        } elseif ($category) {
            $categoryLabel = $isArabic
                ? ($activeCategory?->name_ar ?: $activeCategory?->name ?: ucfirst($category))
                : ($activeCategory?->name ?: ucfirst($category));
            $title = $isArabic
                ? ($activeCategory?->meta_title_ar ?: "{$categoryLabel} — منتجات جلدية مصنوعة يدوياً")
                : ($activeCategory?->meta_title ?: "{$categoryLabel} — Handcrafted Leather Goods");
            $description = $isArabic
                ? ($activeCategory?->meta_description_ar ?: $activeCategory?->description_ar ?: "تصفح مجموعة {$categoryLabel} من الجلد الطبيعي، المختارة بعناية من آرتيزان ليذر، العلامة التجارية التي تتخذ من عُمان مقراً لها.")
                : ($activeCategory?->meta_description ?: $activeCategory?->description ?: "Browse our genuine leather {$category} collection, carefully selected by Artisan Leather, an Oman-based leather goods brand.");
        } else {
            $title = $isArabic ? 'جميع المجموعات — منتجات جلد طبيعي' : 'All Collections — Genuine Leather Goods';
            $description = $isArabic ? 'استكشف مجموعات آرتيزان ليذر من المحافظ والحقائب والأحزمة والإكسسوارات الجلدية.' : 'Explore Artisan Leather wallets, bags, belts and accessories.';
        }

        return view('prerender.meta', [
            ...$urls,
            'title' => $title,
            'description' => $description,
            'image' => $image,
            'type' => 'website',
            'products' => $this->productCards($products, $isArabic),
            'productListTitle' => $isArabic ? 'المنتجات' : 'Products',
            'guide' => $isArabic ? ($activeCategory?->selection_guide_ar ?: $activeCategory?->selection_guide) : $activeCategory?->selection_guide,
            'guides' => $activeCategory?->related_links ?? [],
        ]);
    }

    private function legalPage(Request $request, string $slug)
    {
        $language = $this->language($request);
        $isArabic = $language === 'ar';
        $urls = $this->commonViewData('/'.$slug, $language);

        if (! self::isBot($request)) {
            return redirect($urls['url']);
        }

        $page = LegalPage::where('slug', $slug)->firstOrFail();
        $title = $isArabic && filled($page->title_ar) ? $page->title_ar : $page->title;
        $bodyHtml = collect($page->sections ?? [])->map(function (array $section) use ($isArabic): string {
            $heading = $isArabic && filled($section['heading_ar'] ?? null)
                ? $section['heading_ar']
                : ($section['heading'] ?? '');
            $body = $isArabic && filled($section['body_ar'] ?? null)
                ? $section['body_ar']
                : ($section['body'] ?? '');

            return '<section><h2>'.e($heading).'</h2><div>'.nl2br(e($body)).'</div></section>';
        })->join('');

        return view('prerender.meta', [
            ...$urls,
            'title' => $title,
            'noIndex' => $slug !== 'returns',
            'description' => match ($slug) {
                'privacy' => $isArabic ? 'كيف تجمع أرتيزان ليذر معلوماتك الشخصية وتستخدمها وتحميها.' : 'How Artisan Leather collects, uses and protects your personal information.',
                'terms' => $isArabic ? 'الشروط والأحكام التي تحكم استخدامك لموقع أرتيزان ليذر وطلباتك.' : 'The terms and conditions governing your use of the Artisan Leather website and orders.',
                'returns' => $isArabic ? 'اطّلع على سياسة الإرجاع والاستبدال لدى أرتيزان ليذر وشروط الأهلية وطريقة التواصل لطلب المساعدة.' : 'Read the Artisan Leather returns and exchanges policy, eligibility conditions and how to request assistance.',
            },
            'image' => 'https://artisanleatherom.com/og-image.jpg',
            'type' => 'website',
            'bodyHtml' => $bodyHtml,
        ]);
    }
}
