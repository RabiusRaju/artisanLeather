<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use App\Models\Product;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SlugProtectionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        activity()->disableLogging();
        $this->createMinimalSchema();
    }

    protected function tearDown(): void
    {
        Schema::dropAllTables();

        parent::tearDown();
    }

    public function test_new_products_generate_valid_unique_slugs(): void
    {
        $category = $this->category();

        $first = Product::create($this->productData($category->id, 'Heritage Wallet'));
        $second = Product::create($this->productData($category->id, 'Heritage Wallet'));

        $this->assertSame('heritage-wallet', $first->slug);
        $this->assertSame('heritage-wallet-2', $second->slug);
    }

    public function test_new_posts_generate_valid_unique_slugs(): void
    {
        $first = Post::create($this->postData('Leather Care Guide'));
        $second = Post::create($this->postData('Leather Care Guide'));

        $this->assertSame('leather-care-guide', $first->slug);
        $this->assertSame('leather-care-guide-2', $second->slug);
    }

    public function test_product_content_and_localized_updates_preserve_slug_and_api_lookup(): void
    {
        $product = Product::create($this->productData($this->category()->id, 'Original Product'));
        $slug = $product->slug;

        $product->update([
            'name' => 'Updated English Product',
            'name_ar' => 'منتج عربي محدث',
            'description' => 'Updated English description.',
            'description_ar' => 'وصف عربي محدث.',
            'meta_title' => 'Updated Product SEO Title',
            'meta_title_ar' => 'عنوان سيو محدث',
        ]);

        $this->assertSame($slug, $product->fresh()->slug);
        $this->getJson("/api/v1/products/{$slug}")
            ->assertOk()
            ->assertJsonPath('data.slug', $slug);
    }

    public function test_post_english_arabic_and_bangla_updates_preserve_slug_and_api_lookup(): void
    {
        $post = Post::create($this->postData('Original Blog Title'));
        $slug = $post->slug;

        $post->update([
            'title' => 'Updated English Blog Title',
            'title_ar' => 'عنوان عربي محدث',
            'title_bn' => 'আপডেট করা বাংলা শিরোনাম',
            'content' => '<p>Updated English content.</p>',
            'content_ar' => '<p>محتوى عربي محدث.</p>',
            'content_bn' => '<p>আপডেট করা বাংলা বিষয়বস্তু।</p>',
            'meta_title' => 'Updated Blog SEO Title',
            'meta_title_ar' => 'عنوان سيو عربي محدث',
            'meta_title_bn' => 'আপডেট করা বাংলা এসইও শিরোনাম',
        ]);

        $this->assertSame($slug, $post->fresh()->slug);
        $this->getJson("/api/v1/posts/{$slug}")
            ->assertOk()
            ->assertJsonPath('data.slug', $slug);
    }

    public function test_existing_product_slug_replacement_is_rejected_at_save_time(): void
    {
        $product = Product::create($this->productData($this->category()->id, 'Protected Product'));

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('This existing URL slug is protected and cannot be changed.');

        $product->update(['slug' => 'replacement-product-url']);
    }

    public function test_existing_post_slug_replacement_is_rejected_at_save_time(): void
    {
        $post = Post::create($this->postData('Protected Post'));

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('This existing URL slug is protected and cannot be changed.');

        $post->update(['slug' => 'replacement-blog-url']);
    }

    public function test_existing_slug_spelling_and_formatting_are_preserved_exactly(): void
    {
        $category = $this->category();
        $timestamp = now();

        $productId = DB::table('products')->insertGetId([
            'category_id' => $category->id,
            'name' => 'Legacy Product',
            'slug' => 'Legacy_Slug--Exact',
            'price' => '20.000',
            'is_active' => true,
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ]);
        $postId = DB::table('posts')->insertGetId([
            'title' => 'Legacy Post',
            'slug' => 'Legacy_Post--Exact',
            'content' => '<p>Legacy post content.</p>',
            'is_published' => false,
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ]);

        Product::findOrFail($productId)->update(['name' => 'Updated Legacy Product']);
        Post::findOrFail($postId)->update(['title' => 'Updated Legacy Post']);

        $this->assertSame('Legacy_Slug--Exact', Product::findOrFail($productId)->slug);
        $this->assertSame('Legacy_Post--Exact', Post::findOrFail($postId)->slug);
    }

    public function test_bulk_content_updates_do_not_regenerate_slugs(): void
    {
        $product = Product::create($this->productData($this->category()->id, 'Bulk Product'));
        $post = Post::create($this->postData('Bulk Post'));

        Product::query()->whereKey($product->id)->update(['name' => 'Bulk Updated Product']);
        Post::query()->whereKey($post->id)->update(['title' => 'Bulk Updated Post']);

        $this->assertSame('bulk-product', $product->fresh()->slug);
        $this->assertSame('bulk-post', $post->fresh()->slug);
    }

    private function category(): Category
    {
        return Category::create([
            'name' => 'Wallets',
            'slug' => 'wallets-'.fake()->unique()->numberBetween(1, 999999),
            'is_active' => true,
        ]);
    }

    private function productData(int $categoryId, string $name): array
    {
        return [
            'category_id' => $categoryId,
            'name' => $name,
            'description' => 'Product description.',
            'price' => '20.000',
            'is_active' => true,
        ];
    }

    private function postData(string $title): array
    {
        return [
            'title' => $title,
            'excerpt' => 'Article summary.',
            'content' => '<p>Article content for slug protection testing.</p>',
            'is_published' => true,
            'published_at' => now()->subMinute(),
        ];
    }

    private function createMinimalSchema(): void
    {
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
            $table->string('name_ar')->nullable();
            $table->string('slug')->unique();
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('category_id');
            $table->unsignedBigInteger('brand_id')->nullable();
            $table->string('name');
            $table->string('name_ar')->nullable();
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->text('description_ar')->nullable();
            $table->decimal('price', 10, 3);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->string('meta_title')->nullable();
            $table->string('meta_title_ar')->nullable();
            $table->string('meta_description')->nullable();
            $table->string('meta_description_ar')->nullable();
            $table->json('tags')->nullable();
            $table->json('tags_ar')->nullable();
            $table->timestamps();
        });

        Schema::create('product_stock', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->integer('quantity')->default(0);
            $table->timestamps();
        });

        Schema::create('product_images', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->string('url')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('product_colors', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('product_details', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('product_specifications', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('product_faqs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('reviews', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->integer('rating')->default(5);
            $table->boolean('is_approved')->default(false);
            $table->timestamps();
        });

        Schema::create('posts', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->string('title_ar')->nullable();
            $table->string('title_bn')->nullable();
            $table->string('slug')->unique();
            $table->text('excerpt')->nullable();
            $table->text('excerpt_ar')->nullable();
            $table->text('excerpt_bn')->nullable();
            $table->longText('content');
            $table->longText('content_ar')->nullable();
            $table->longText('content_bn')->nullable();
            $table->string('category')->default('general');
            $table->json('tags')->nullable();
            $table->string('author')->default('Artisan Leather');
            $table->string('meta_title')->nullable();
            $table->string('meta_description')->nullable();
            $table->string('meta_title_ar')->nullable();
            $table->string('meta_description_ar')->nullable();
            $table->string('meta_title_bn')->nullable();
            $table->string('meta_description_bn')->nullable();
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->unsignedInteger('read_time')->default(3);
            $table->timestamps();
        });
    }
}
