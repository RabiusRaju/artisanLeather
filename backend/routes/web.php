<?php

use App\Http\Controllers\PrerenderController;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\Post;
use App\Models\Product;
use Illuminate\Support\Facades\Route;

Route::get('/', fn() => redirect('/admin'));

// ── Social preview prerender (for Facebook/WhatsApp/Twitter/etc. bots) ─────
// The Caddy server in front of the static SPA at artisanleatherom.com should
// route bot requests for /blog/{slug}, /product/{slug} and /survey/{slug}
// here instead of serving the static index.html, so each page gets its own
// title/image instead of always the generic homepage info.
Route::withoutMiddleware([
    \Illuminate\Cookie\Middleware\EncryptCookies::class,
    \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
    \Illuminate\Session\Middleware\StartSession::class,
    \Illuminate\View\Middleware\ShareErrorsFromSession::class,
    \Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class,
])->group(function () {
    Route::get('/route-check/{kind}/{slug}', function (string $kind, string $slug) {
        $exists = match ($kind) {
            'product' => Product::where('is_active', true),
            'collections' => Category::where('is_active', true),
            'blog' => Post::published(),
        };
        $field = $kind === 'product' && is_numeric($slug) ? 'id' : 'slug';
        if (! $exists->where($field, $slug)->exists()) {
            return response('Not Found', 404)->header('Cache-Control', 'no-store');
        }

        return response()->noContent();
    })->whereIn('kind', ['product', 'collections', 'blog']);
    Route::get('/prerender/blog',           [PrerenderController::class, 'blogIndex']);
    Route::get('/prerender/blog/{slug}',    [PrerenderController::class, 'blogPost']);
    Route::get('/prerender/product/{slug}', [PrerenderController::class, 'product']);
    Route::get('/prerender/survey/{slug}',  [PrerenderController::class, 'survey']);
    Route::get('/prerender/share/{token}',  [PrerenderController::class, 'shareLink']);
    Route::get('/prerender/home',           [PrerenderController::class, 'home']);
    Route::get('/prerender/about',          [PrerenderController::class, 'about']);
    Route::get('/prerender/contact',        [PrerenderController::class, 'contact']);
    Route::get('/prerender/collections/{category?}', [PrerenderController::class, 'collections']);
    Route::get('/prerender/track',          [PrerenderController::class, 'track']);
    Route::get('/prerender/returns',        [PrerenderController::class, 'returns']);
    Route::get('/prerender/privacy',        [PrerenderController::class, 'privacy']);
    Route::get('/prerender/terms',          [PrerenderController::class, 'terms']);
});

// ── Dynamic XML Sitemap ────────────────────────────────────────────────────
Route::get('/sitemap.xml', function () {
    $products = Product::where('is_active', true)
        ->select('slug', 'updated_at')
        ->orderBy('sort_order')
        ->get();

    $brands = Brand::where('is_active', true)
        ->select('slug', 'updated_at')
        ->get();

    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"
        xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";

    $appendLocalizedUrl = function (string $path, ?string $lastmod, string $freq, float $priority) use (&$xml): void {
        $english = "https://artisanleatherom.com{$path}";
        $arabic = "{$english}?lang=ar";

        foreach ([$english, $arabic] as $location) {
            $xml .= "  <url>\n";
            $xml .= '    <loc>'.htmlspecialchars($location, ENT_XML1)."</loc>\n";
            $xml .= "    <changefreq>{$freq}</changefreq>\n";
            $xml .= "    <priority>{$priority}</priority>\n";
            if ($lastmod !== null) {
                $xml .= "    <lastmod>{$lastmod}</lastmod>\n";
            }
            $xml .= "    <xhtml:link rel=\"alternate\" hreflang=\"en\" href=\"{$english}\" />\n";
            $xml .= "    <xhtml:link rel=\"alternate\" hreflang=\"ar\" href=\"{$arabic}\" />\n";
            $xml .= "    <xhtml:link rel=\"alternate\" hreflang=\"x-default\" href=\"{$english}\" />\n";
            $xml .= "  </url>\n";
        }
    };

    // ── Static pages ──────────────────────────────────────────────────────
    $static = [
        ['/', 1.0, 'weekly'],
        ['/collections', 0.9, 'weekly'],
        ['/collections/wallets', 0.8, 'weekly'],
        ['/collections/bags', 0.8, 'weekly'],
        ['/collections/belts', 0.8, 'weekly'],
        ['/collections/accessories', 0.8, 'weekly'],
        ['/about', 0.6, 'monthly'],
        ['/contact', 0.6, 'monthly'],
        ['/returns', 0.5, 'yearly'],
        ['/track', 0.4, 'monthly'],
    ];

    foreach ($static as [$path, $priority, $freq]) {
        $appendLocalizedUrl($path, null, $freq, $priority);
    }

    // ── Product pages ─────────────────────────────────────────────────────
    foreach ($products as $product) {
        $lastmod = $product->updated_at->toAtomString();
        $appendLocalizedUrl("/product/{$product->slug}", $lastmod, 'weekly', 0.85);
    }

    // ── Collection brand pages ────────────────────────────────────────────
    foreach ($brands as $brand) {
        $lastmod = $brand->updated_at->toAtomString();
        $xml .= "  <url>\n";
        $xml .= "    <loc>https://artisanleatherom.com/collections?brand={$brand->slug}</loc>\n";
        $xml .= "    <changefreq>monthly</changefreq>\n";
        $xml .= "    <priority>0.7</priority>\n";
        $xml .= "    <lastmod>{$lastmod}</lastmod>\n";
        $xml .= "  </url>\n";
    }

    // ── Blog listing + individual posts ──────────────────────────────────
    $posts = Post::published()->select('slug', 'updated_at')->latest('published_at')->get();
    $appendLocalizedUrl('/blog', $posts->max('updated_at')?->toAtomString(), 'weekly', 0.75);
    foreach ($posts as $post) {
        $lastmod = $post->updated_at->toAtomString();
        $appendLocalizedUrl("/blog/{$post->slug}", $lastmod, 'monthly', 0.65);
    }

    $xml .= '</urlset>';

    return response($xml, 200)
        ->header('Content-Type', 'application/xml')
        ->header('Cache-Control', 'public, max-age=3600');
})->withoutMiddleware([
    \Illuminate\Cookie\Middleware\EncryptCookies::class,
    \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
    \Illuminate\Session\Middleware\StartSession::class,
    \Illuminate\View\Middleware\ShareErrorsFromSession::class,
    \Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class,
])->name('sitemap');

// ── robots.txt served by Laravel ──────────────────────────────────────────
Route::get('/robots.txt', function () {
    $content = "User-agent: *\nAllow: /\n\n";
    $content .= "# Private pages\n";
    $content .= "Disallow: /cart\nDisallow: /checkout\nDisallow: /account\n";
    $content .= "Disallow: /login\nDisallow: /register\nDisallow: /order-confirmation\n\n";
    $content .= "Sitemap: https://artisanleatherom.com/sitemap.xml\n";
    return response($content, 200)
        ->header('Content-Type', 'text/plain')
        ->header('Cache-Control', 'public, max-age=3600');
})->withoutMiddleware([
    \Illuminate\Cookie\Middleware\EncryptCookies::class,
    \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
    \Illuminate\Session\Middleware\StartSession::class,
    \Illuminate\View\Middleware\ShareErrorsFromSession::class,
    \Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class,
])->name('robots');

// ── Invoice print view — protected by admin auth ──────────────────────────
// C-4 FIX: Use Filament's panel middleware so auth redirect goes to admin login,
// not the non-existent web 'login' route. Also removed 'verified' — User model
// does not implement MustVerifyEmail so it was always a no-op.
Route::middleware(['panel:admin', Filament\Http\Middleware\Authenticate::class])
    ->group(function () {
        Route::get('/invoice/{order}', function (Order $order) {
            $order->loadMissing('items');
            return view('invoice.show', compact('order'));
        })->name('invoice.show');
    });
