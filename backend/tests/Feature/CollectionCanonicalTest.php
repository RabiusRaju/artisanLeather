<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CollectionCanonicalTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        activity()->disableLogging();

        Schema::create('categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('name_ar')->nullable();
            $table->string('slug')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('brands', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('category_id')->nullable();
            $table->string('name');
            $table->string('name_ar')->nullable();
            $table->string('slug')->unique();
            $table->decimal('price', 10, 3)->default(0);
            $table->string('cta_type')->default('add_to_cart');
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
        Schema::create('product_images', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->string('url')->nullable();
            $table->string('alt_text')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
        Schema::create('product_stock', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->integer('quantity')->default(0);
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropAllTables();

        parent::tearDown();
    }

    public function test_arabic_collection_uses_self_referencing_canonical_and_reciprocal_alternates(): void
    {
        $this->withHeader('User-Agent', 'Googlebot')
            ->get('/prerender/collections?lang=ar')
            ->assertOk()
            ->assertSee('<html lang="ar" dir="rtl">', escape: false)
            ->assertSee('<link rel="canonical" href="https://artisanleatherom.com/collections?lang=ar" />', escape: false)
            ->assertSee('<link rel="alternate" hreflang="en" href="https://artisanleatherom.com/collections" />', escape: false)
            ->assertSee('<link rel="alternate" hreflang="ar" href="https://artisanleatherom.com/collections?lang=ar" />', escape: false)
            ->assertSee('<link rel="alternate" hreflang="x-default" href="https://artisanleatherom.com/collections" />', escape: false);
    }

    public function test_english_collection_and_lang_en_share_language_neutral_canonical(): void
    {
        foreach (['/prerender/collections', '/prerender/collections?lang=en'] as $path) {
            $this->withHeader('User-Agent', 'Googlebot')
                ->get($path)
                ->assertOk()
                ->assertSee('<link rel="canonical" href="https://artisanleatherom.com/collections" />', escape: false);
        }
    }

    public function test_collection_crawler_page_links_every_active_product_with_price_and_availability(): void
    {
        Product::unguarded(function (): void {
            Product::query()->create([
                'name' => 'Visible Wallet',
                'slug' => 'visible-wallet',
                'price' => 20,
                'cta_type' => 'pre_order',
                'is_active' => true,
            ]);
            Product::query()->create([
                'name' => 'Private Wallet',
                'slug' => 'private-wallet',
                'price' => 10,
                'is_active' => false,
            ]);
        });

        $this->withHeader('User-Agent', 'Googlebot')
            ->get('/prerender/collections')
            ->assertOk()
            ->assertSee('https://artisanleatherom.com/product/visible-wallet', escape: false)
            ->assertSee('20.000 OMR')
            ->assertSee('Pre-order')
            ->assertDontSee('private-wallet');
    }

    public function test_unknown_collection_returns_not_found_to_crawlers(): void
    {
        $this->withHeader('User-Agent', 'Googlebot')
            ->get('/prerender/collections/not-a-category')
            ->assertNotFound();
    }
}
