<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductStock;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MetaCatalogFeedTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        activity()->disableLogging();
        config(['app.url' => 'https://api.artisanleatherom.com']);
        $this->createSchema();
    }

    protected function tearDown(): void
    {
        Schema::dropAllTables();

        parent::tearDown();
    }

    public function test_feed_contains_meta_compatible_public_product_data_and_matching_pixel_id(): void
    {
        $product = $this->product(['description' => '<p>Handmade &amp; durable.</p>', 'price' => '20.000']);
        ProductStock::create(['product_id' => $product->id, 'quantity' => 4]);
        ProductImage::create(['product_id' => $product->id, 'url' => 'products/wallet-main.webp', 'sort_order' => 1]);
        ProductImage::create(['product_id' => $product->id, 'url' => 'https://cdn.example.com/wallet-side.webp', 'sort_order' => 2]);

        $response = $this->get('/api/meta/catalog-feed.csv');

        $response->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8')
            ->assertHeader('x-content-type-options', 'nosniff');

        $rows = $this->csvRows($response->streamedContent());

        $this->assertSame('id', $rows[0][0]);
        $this->assertSame((string) $product->id, $rows[1][0]);
        $this->assertSame('Heritage Wallet', $rows[1][1]);
        $this->assertSame('Handmade & durable.', $rows[1][2]);
        $this->assertSame('in stock', $rows[1][3]);
        $this->assertSame('new', $rows[1][4]);
        $this->assertSame('20.000 OMR', $rows[1][5]);
        $this->assertSame('https://artisanleatherom.com/product/heritage-wallet', $rows[1][6]);
        $this->assertSame('https://api.artisanleatherom.com/storage/products/wallet-main.webp', $rows[1][7]);
        $this->assertSame('Artisan Leather', $rows[1][8]);
        $this->assertSame('Wallets', $rows[1][9]);
        $this->assertSame('4', $rows[1][10]);
        $this->assertSame('AL-'.$product->id, $rows[1][11]);
        $this->assertSame('https://cdn.example.com/wallet-side.webp', $rows[1][12]);
    }

    public function test_feed_excludes_inactive_products_and_marks_active_zero_stock_products_unavailable(): void
    {
        $active = $this->product(['name' => 'Active Bag', 'slug' => 'active-bag']);
        ProductStock::create(['product_id' => $active->id, 'quantity' => 0]);
        ProductImage::create(['product_id' => $active->id, 'url' => 'products/active.webp']);

        $inactive = $this->product(['name' => 'Private Bag', 'slug' => 'private-bag', 'is_active' => false]);
        ProductStock::create(['product_id' => $inactive->id, 'quantity' => 10]);
        ProductImage::create(['product_id' => $inactive->id, 'url' => 'products/private.webp']);

        $rows = $this->csvRows($this->get('/api/meta/catalog-feed.csv')->streamedContent());

        $this->assertCount(2, $rows);
        $this->assertSame((string) $active->id, $rows[1][0]);
        $this->assertSame('out of stock', $rows[1][3]);
        $this->assertStringNotContainsString('Private Bag', implode("\n", array_map(fn ($row) => implode(',', $row), $rows)));
    }

    public function test_feed_omits_products_without_a_public_https_image(): void
    {
        $product = $this->product();
        ProductImage::create(['product_id' => $product->id, 'url' => 'http://insecure.example.com/wallet.webp']);

        $rows = $this->csvRows($this->get('/api/meta/catalog-feed.csv')->streamedContent());

        $this->assertCount(1, $rows);
    }

    private function product(array $overrides = []): Product
    {
        $category = Category::firstOrCreate(
            ['slug' => 'wallets'],
            ['name' => 'Wallets', 'is_active' => true],
        );
        $brand = Brand::firstOrCreate(
            ['slug' => 'artisan-leather'],
            ['name' => 'Artisan Leather', 'is_active' => true],
        );

        return Product::create(array_merge([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'Heritage Wallet',
            'slug' => 'heritage-wallet',
            'description' => 'Premium leather wallet.',
            'price' => '20.000',
            'is_active' => true,
        ], $overrides));
    }

    private function csvRows(string $content): array
    {
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $content);
        rewind($stream);

        $rows = [];
        while (($row = fgetcsv($stream, escape: '')) !== false) {
            $rows[] = $row;
        }
        fclose($stream);

        return $rows;
    }

    private function createSchema(): void
    {
        Schema::create('categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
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
            $table->unsignedBigInteger('category_id');
            $table->unsignedBigInteger('brand_id')->nullable();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('tagline')->nullable();
            $table->text('description')->nullable();
            $table->decimal('price', 10, 3);
            $table->string('sku')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('product_stock', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->integer('quantity')->default(0);
            $table->integer('minimum_alert')->default(0);
            $table->integer('reorder_qty')->default(0);
            $table->string('location')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
        Schema::create('product_images', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->string('url')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
    }
}
