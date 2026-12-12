<?php
namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Post;
use App\Models\Product;
use App\Models\ProductShareLink;
use App\Models\Setting;
use App\Models\Survey;
use Illuminate\Http\Request;

class PrerenderController extends Controller
{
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
            'vkShare', 'SkypeUriPreview', 'Googlebot', 'bingbot', 'Applebot',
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
        $url = 'https://artisanleatherom.com/blog';

        if (!self::isBot($request)) {
            return redirect($url);
        }

        return view('prerender.meta', [
            'title'       => 'The Leather Journal — Care Guides & Style Tips',
            'description' => 'Expert leather care guides, style tips, and stories from the artisans at Artisan Leather, Muscat Oman.',
            'image'       => 'https://artisanleatherom.com/og-image.jpg',
            'url'         => $url,
            'type'        => 'website',
        ]);
    }

    // GET /prerender/track
    public function track(Request $request)
    {
        $url = 'https://artisanleatherom.com/track';

        if (!self::isBot($request)) {
            return redirect($url);
        }

        return view('prerender.meta', [
            'title'       => 'Track Your Order',
            'description' => 'Track your Artisan Leather order status in real-time.',
            'image'       => 'https://artisanleatherom.com/og-image.jpg',
            'url'         => $url,
            'type'        => 'website',
        ]);
    }

    // GET /prerender/blog/{slug}
    public function blogPost(Request $request, string $slug)
    {
        $language = in_array($request->query('lang'), ['ar', 'bn'], true) ? $request->query('lang') : 'en';
        $isArabic = $language === 'ar';
        $isBangla = $language === 'bn';
        $url = "https://artisanleatherom.com/blog/{$slug}?lang={$language}";

        // Defence in depth: if a human reaches this route directly (Caddy
        // misconfigured, or someone shared this URL), send them straight to
        // the real SPA page instead of showing the bare meta-only HTML.
        if (!self::isBot($request)) {
            return redirect($url);
        }

        $post = Post::published()->where('slug', $slug)->firstOrFail();

        $image = $post->featured_image
            ? (str_starts_with($post->featured_image, 'http') ? $post->featured_image : asset('storage/' . $post->featured_image))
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
            '@context'         => 'https://schema.org',
            '@type'            => 'Article',
            'headline'         => $title,
            'description'      => strip_tags($description),
            'image'            => $image,
            'datePublished'    => $post->published_at?->toIso8601String(),
            'dateModified'     => $post->updated_at?->toIso8601String(),
            'author'           => ['@type' => 'Organization', 'name' => 'Artisan Leather'],
            'publisher'        => [
                '@type' => 'Organization',
                'name'  => 'Artisan Leather',
                'logo'  => ['@type' => 'ImageObject', 'url' => 'https://artisanleatherom.com/logo.png'],
            ],
        ]);

        // Include a plain-text excerpt of the actual content for Googlebot.
        $bodyContent = mb_substr(strip_tags($content), 0, 1500);

        return view('prerender.meta', [
            'title'       => $title,
            'description' => $description,
            'image'       => $image,
            'url'         => $url,
            'type'        => 'article',
            'schema'      => $schema,
            'bodyContent' => $bodyContent,
        ]);
    }

    // GET /prerender/returns
    public function returns(Request $request)
    {
        $url = 'https://artisanleatherom.com/returns';

        if (!self::isBot($request)) {
            return redirect($url);
        }

        return view('prerender.meta', [
            'title'       => 'Returns & Exchanges — Artisan Leather',
            'description' => '7-day return policy on all Artisan Leather orders. Unused, unaltered items in original packaging accepted. Exchanges welcome. Contact us via WhatsApp to initiate.',
            'image'       => 'https://artisanleatherom.com/og-image.jpg',
            'url'         => $url,
            'type'        => 'website',
        ]);
    }

    // GET /prerender/product/{slug}
    public function product(Request $request, string $slug)
    {
        $language = $request->query('lang') === 'ar' ? 'ar' : 'en';
        $isArabic = $language === 'ar';
        $url = "https://artisanleatherom.com/product/{$slug}?lang={$language}";

        if (!self::isBot($request)) {
            return redirect($url);
        }

        $product   = Product::with([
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
        $image     = $imagePath
            ? (str_starts_with($imagePath, 'http') ? $imagePath : asset('storage/' . $imagePath))
            : null;
        $images = $product->images
            ->pluck('url')
            ->filter()
            ->map(fn ($path) => str_starts_with($path, 'http') ? $path : asset('storage/' . $path))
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
        $tags = $isArabic && !empty($product->tags_ar) ? $product->tags_ar : ($product->tags ?? []);
        $availability = match (true) {
            ($product->cta_type ?? 'add_to_cart') === 'pre_order' => 'https://schema.org/PreOrder',
            ($product->cta_type ?? 'add_to_cart') === 'sold_out' => 'https://schema.org/OutOfStock',
            $product->in_stock => 'https://schema.org/InStock',
            default => 'https://schema.org/OutOfStock',
        };

        $schemaData = [
            '@context'    => 'https://schema.org/',
            '@type'       => 'Product',
            'name'        => $title,
            'description' => strip_tags($bodyDescription),
            'image'       => $images ?: ($image ? [$image] : []),
            'sku'         => $product->sku ?: null,
            'material'    => $isArabic && $product->leather_type_ar ? $product->leather_type_ar : ($product->leather_type ?: $product->material),
            'color'       => $product->colors->map(fn ($color) => $isArabic && $color->name_ar ? $color->name_ar : $color->name)->filter()->values()->all(),
            'category'    => $categoryName,
            'keywords'    => $tags ? implode(', ', $tags) : null,
            'brand'       => [
                '@type' => 'Brand',
                'name'  => $brandName,
            ],
            'offers' => [
                '@type'         => 'Offer',
                'url'           => $url,
                'priceCurrency' => 'OMR',
                'price'         => number_format((float) $product->price, 3, '.', ''),
                'availability'  => $availability,
                'seller'        => ['@type' => 'Organization', 'name' => 'Artisan Leather'],
            ],
        ];

        if ($product->review_count > 0) {
            $schemaData['aggregateRating'] = [
                '@type'       => 'AggregateRating',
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
            $product->specifications->map(fn ($spec) => ($isArabic && $spec->label_ar ? $spec->label_ar : $spec->label) . ': ' . ($isArabic && $spec->value_ar ? $spec->value_ar : $spec->value))->join(' '),
            $faqs->map(fn ($faq) => ($isArabic && $faq->question_ar ? $faq->question_ar : $faq->question) . ' ' . ($isArabic && $faq->answer_ar ? $faq->answer_ar : $faq->answer))->join(' '),
        ])->filter()->map(fn ($content) => strip_tags($content))->join(' ');

        return view('prerender.meta', [
            'title'       => $title,
            'description' => $description,
            'image'       => $image,
            'url'         => $url,
            'type'        => 'product',
            'schema'      => $schema,
            'extraSchema' => $faqSchema,
            'bodyContent' => $bodyContent,
        ]);
    }

    // GET /prerender/survey/{slug}
    public function survey(Request $request, string $slug)
    {
        $url = "https://artisanleatherom.com/survey/{$slug}";

        if (!self::isBot($request)) {
            return redirect($url);
        }

        $survey = Survey::where('slug', $slug)->firstOrFail();

        // Surveys have no dedicated image field — fall back to the first
        // question's image (if any), otherwise no og:image at all.
        $firstQuestionImage = $survey->questions()->whereNotNull('image_path')->value('image_path');
        $image = $firstQuestionImage ? asset('storage/' . $firstQuestionImage) : null;

        return view('prerender.meta', [
            'title'       => $survey->title,
            'description' => $survey->description ?: 'Share your feedback with Artisan Leather — it only takes a minute.',
            'image'       => $image,
            'url'         => $url,
            'type'        => 'website',
        ]);
    }

    // GET /prerender/share/{token}
    public function shareLink(Request $request, string $token)
    {
        $language = $request->query('lang') === 'ar' ? 'ar' : 'en';
        $isArabic = $language === 'ar';
        $url = "https://artisanleatherom.com/share/{$token}?lang={$language}";

        if (!self::isBot($request)) {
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
            ? (str_starts_with($imagePath, 'http') ? $imagePath : asset('storage/' . $imagePath))
            : null;

        $count = $products->count();
        $title = $isArabic && $link->name_ar
            ? $link->name_ar
            : ($link->name ?: ($isArabic ? 'مجموعة مختارة — آرتيزان ليذر' : 'A Curated Selection — Artisan Leather'));
        $description = match (true) {
            $isArabic && $count > 0 => "مجموعة مختارة من {$count} منتج من آرتيزان ليذر.",
            $isArabic => 'مجموعة مختارة من منتجات آرتيزان ليذر.',
            $count > 0 => "A curated selection of {$count} product" . ($count === 1 ? '' : 's') . " from Artisan Leather.",
            default => 'A curated selection of products from Artisan Leather.',
        };

        return view('prerender.meta', [
            'title'       => $title,
            'description' => $description,
            'image'       => $image,
            'url'         => $url,
            'type'        => 'website',
        ]);
    }

    // GET /prerender/  (homepage)
    public function home(Request $request)
    {
        $url = 'https://artisanleatherom.com/';

        if (!self::isBot($request)) {
            return redirect($url);
        }

        $settings = Setting::pluck('value', 'key');

        return view('prerender.meta', [
            'title'       => $settings['homepage.seo.meta_title'] ?: 'Luxury Leather Wallets, Bags & Accessories',
            'description' => $settings['homepage.seo.meta_description'] ?: 'Discover premium handcrafted leather wallets, bags, belts and accessories from Artisan Leather, Muscat Oman, with delivery across Oman and the GCC.',
            'image'       => 'https://artisanleatherom.com/og-image.jpg',
            'url'         => $url,
            'type'        => 'website',
        ]);
    }

    // GET /prerender/about
    public function about(Request $request)
    {
        $url = 'https://artisanleatherom.com/about';

        if (!self::isBot($request)) {
            return redirect($url);
        }

        $settings = Setting::pluck('value', 'key');

        return view('prerender.meta', [
            'title'       => $settings['about.seo.meta_title'] ?: 'Our Story — Leather Artisans, Muscat',
            'description' => $settings['about.seo.meta_description'] ?: "Learn about Artisan Leather's heritage, craftsmanship philosophy, and the skilled artisans behind every handcrafted leather piece made in Muscat, Oman.",
            'image'       => 'https://artisanleatherom.com/og-image.jpg',
            'url'         => $url,
            'type'        => 'website',
        ]);
    }

    // GET /prerender/contact
    public function contact(Request $request)
    {
        $url = 'https://artisanleatherom.com/contact';

        if (!self::isBot($request)) {
            return redirect($url);
        }

        return view('prerender.meta', [
            'title'       => 'Contact Us — Muscat, Oman',
            'description' => "Contact Artisan Leather via WhatsApp, email or our online form. We're based in Muscat, Oman and deliver across the GCC. Custom orders and enquiries welcome.",
            'image'       => 'https://artisanleatherom.com/og-image.jpg',
            'url'         => $url,
            'type'        => 'website',
        ]);
    }

    // GET /prerender/collections/{category?}
    public function collections(Request $request, ?string $category = null)
    {
        $language = $request->query('lang') === 'ar' ? 'ar' : 'en';
        $isArabic = $language === 'ar';
        $url = 'https://artisanleatherom.com/collections' . ($category ? "/{$category}" : '');
        $brandSlug = $request->query('brand');
        $query = array_filter([
            'brand' => $brandSlug,
            'lang' => $isArabic ? 'ar' : null,
        ]);
        if ($query !== []) {
            $url .= '?' . http_build_query($query);
        }

        if (!self::isBot($request)) {
            return redirect($url);
        }

        $activeBrand    = $brandSlug ? Brand::where('slug', $brandSlug)->where('is_active', true)->first() : null;
        $activeCategory = $category
            ? Category::where('slug', $category)->where('is_active', true)->first()
            : null;

        $productQuery = Product::with('images')->where('is_active', true);
        if ($activeBrand) {
            $productQuery->where('brand_id', $activeBrand->id);
        } elseif ($activeCategory) {
            $productQuery->where('category_id', $activeCategory->id);
        }
        $imagePath = $activeCategory?->image ?: $productQuery->first()?->images->first()?->url;
        $image = $imagePath
            ? (str_starts_with($imagePath, 'http') ? $imagePath : asset('storage/' . $imagePath))
            : 'https://artisanleatherom.com/og-image.jpg';

        if ($activeBrand) {
            $title       = "{$activeBrand->name} — Handcrafted Leather";
            $description = "Shop {$activeBrand->name} — handcrafted leather goods available from Artisan Leather in Muscat, Oman. Delivery across Oman and the GCC.";
        } elseif ($category) {
            $categoryLabel = $isArabic
                ? ($activeCategory?->name_ar ?: $activeCategory?->name ?: ucfirst($category))
                : ($activeCategory?->name ?: ucfirst($category));
            $title = $isArabic
                ? ($activeCategory?->meta_title_ar ?: "{$categoryLabel} — منتجات جلدية مصنوعة يدوياً")
                : ($activeCategory?->meta_title ?: "{$categoryLabel} — Handcrafted Leather Goods");
            $description = $isArabic
                ? ($activeCategory?->meta_description_ar ?: $activeCategory?->description_ar ?: "تصفح مجموعة {$categoryLabel} الجلدية المصنوعة يدوياً من أرتيزان ليذر.")
                : ($activeCategory?->meta_description ?: $activeCategory?->description ?: "Browse our handcrafted leather {$category} collection. Premium quality from Artisan Leather in Muscat, Oman, with delivery across Oman and the GCC.");
        } else {
            $title       = 'All Collections — Handcrafted Leather';
            $description = 'Explore the full Artisan Leather collection — wallets, bags, belts and accessories, with delivery across Oman and the GCC.';
        }

        return view('prerender.meta', [
            'title'       => $title,
            'description' => $description,
            'image'       => $image,
            'url'         => $url,
            'type'        => 'website',
        ]);
    }
}
