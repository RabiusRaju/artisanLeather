<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use App\Models\Product;
use App\Services\StagingContentImporter;
use App\Support\StagingDatabaseGuard;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class StagingContentImporterTest extends TestCase
{
    private StagingContentImporter $importer;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        activity()->disableLogging();
        $this->createSchema();
        $this->importer = app(StagingContentImporter::class);
        $this->category = Category::create(['name' => 'Wallets', 'slug' => 'wallets', 'is_active' => true]);
    }

    protected function tearDown(): void
    {
        Schema::dropAllTables();
        parent::tearDown();
    }

    public function test_new_product_and_post_are_created_inactive_and_unpublished_with_multilingual_content(): void
    {
        $productResult = $this->importer->import('product', $this->productPayload(), 'replace', null, 'wallets', true);
        $postResult = $this->importer->import('post', $this->postPayload(), 'replace', null, null, true);

        $product = Product::findOrFail($productResult['id']);
        $post = Post::findOrFail($postResult['id']);
        $this->assertFalse($product->is_active);
        $this->assertSame('محفظة اختبار', $product->name_ar);
        $this->assertFalse($post->is_published);
        $this->assertNull($post->published_at);
        $this->assertSame('শিরোনাম', $post->title_bn);
        $this->assertStringNotContainsString('<script', $post->content);
    }

    public function test_partial_updates_preserve_omitted_fields_slug_and_existing_statuses(): void
    {
        $product = Product::create([
            'category_id' => $this->category->id,
            'name' => 'Existing Product',
            'description' => 'Keep this description.',
            'price' => '20.000',
            'is_active' => true,
        ]);
        $post = Post::create([
            'title' => 'Existing Post',
            'excerpt' => 'Keep this excerpt.',
            'content' => '<p>Keep this content.</p>',
            'is_published' => true,
            'published_at' => now()->subDay(),
        ]);

        $this->importer->import('product', ['name_ar' => 'اسم عربي'], 'partial', $product->id, null, true);
        $this->importer->import('post', ['title_bn' => 'বাংলা শিরোনাম', 'is_published' => false], 'partial', $post->id, null, true);

        $this->assertSame('existing-product', $product->fresh()->slug);
        $this->assertSame('Keep this description.', $product->fresh()->description);
        $this->assertTrue($product->fresh()->is_active);
        $this->assertSame('existing-post', $post->fresh()->slug);
        $this->assertSame('Keep this excerpt.', $post->fresh()->excerpt);
        $this->assertTrue($post->fresh()->is_published);
    }

    public function test_different_existing_slug_and_duplicate_creation_are_rejected(): void
    {
        $post = Post::create([
            'title' => 'Existing Post', 'excerpt' => 'Excerpt', 'content' => '<p>Content</p>', 'is_published' => false,
        ]);

        try {
            $this->importer->import('post', ['slug' => 'replacement', 'title_bn' => 'বাংলা'], 'partial', $post->id, null, true);
            $this->fail('Slug replacement should be rejected.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('slug cannot replace', $exception->getMessage());
        }

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Duplicate post detected');
        $this->importer->import('post', $this->postPayload(['slug' => $post->slug]), 'replace', null, null, true);
    }

    public function test_dry_run_and_failed_relationship_write_roll_back_all_changes(): void
    {
        $before = Product::count();
        $result = $this->importer->import('product', $this->productPayload(), 'replace', null, 'wallets', false);
        $this->assertFalse($result['executed']);
        $this->assertSame($before, Product::count());

        $payload = $this->productPayload(['name' => 'Rollback Product', 'slug' => 'rollback-product']);
        $payload['colors'] = [['name' => 'Brown', 'hex' => '#8B4513']];
        Schema::drop('product_colors');
        try {
            $this->importer->import('product', $payload, 'replace', null, 'wallets', true);
            $this->fail('Invalid relationship write should fail.');
        } catch (\Throwable) {
            $this->assertDatabaseMissing('products', ['slug' => 'rollback-product']);
        }
    }

    public function test_guard_rejects_non_staging_connection_before_database_use(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('not the approved local SSH tunnel');
        (new StagingDatabaseGuard)->assertSafe(DB::connection());
    }

    private function productPayload(array $overrides = []): array
    {
        return array_replace([
            'name' => 'Test Wallet',
            'name_ar' => 'محفظة اختبار',
            'description' => 'English product description.',
            'description_ar' => 'وصف المنتج بالعربية.',
            'price' => '20.000',
            'details' => [['detail' => 'Six card slots', 'detail_ar' => 'ست فتحات بطاقات']],
        ], $overrides);
    }

    private function postPayload(array $overrides = []): array
    {
        return array_replace([
            'title' => 'Test Article',
            'title_ar' => 'مقال اختبار',
            'title_bn' => 'শিরোনাম',
            'excerpt' => 'English excerpt.',
            'excerpt_ar' => 'مقتطف عربي.',
            'excerpt_bn' => 'বাংলা সারাংশ।',
            'content' => '<p>English content.</p><script>alert(1)</script>',
            'content_ar' => '<p>محتوى عربي.</p>',
            'content_bn' => '<p>বাংলা বিষয়বস্তু।</p>',
            'category' => 'general',
            'is_published' => true,
        ], $overrides);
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
        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('category_id');
            $table->unsignedBigInteger('brand_id')->nullable();
            $table->string('name');
            $table->string('name_ar')->nullable();
            $table->string('slug')->unique();
            $table->string('sku')->nullable();
            foreach (['tagline', 'tagline_ar', 'material', 'material_ar', 'leather_type', 'leather_type_ar', 'origin', 'origin_ar', 'cta_label', 'cta_label_ar', 'dimensions', 'dimensions_ar', 'meta_title', 'meta_title_ar'] as $field) {
                $table->string($field)->nullable();
            }
            foreach (['description', 'description_ar', 'story_title', 'story_title_ar', 'story_body', 'story_body_ar', 'care', 'care_ar', 'shipping', 'shipping_ar', 'cta_note', 'cta_note_ar', 'meta_description', 'meta_description_ar'] as $field) {
                $table->text($field)->nullable();
            }
            $table->json('tags')->nullable();
            $table->json('tags_ar')->nullable();
            $table->decimal('price', 10, 3);
            $table->string('cta_type')->default('add_to_cart');
            $table->string('youtube_video_url')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
        Schema::create('posts', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->string('title_ar')->nullable();
            $table->string('title_bn')->nullable();
            $table->string('slug')->unique();
            foreach (['excerpt', 'excerpt_ar', 'excerpt_bn'] as $field) {
                $table->text($field)->nullable();
            }
            $table->longText('content');
            $table->longText('content_ar')->nullable();
            $table->longText('content_bn')->nullable();
            $table->string('featured_image')->nullable();
            $table->string('featured_image_alt')->nullable();
            $table->string('category')->default('general');
            $table->json('tags')->nullable();
            $table->string('author')->default('Artisan Leather');
            foreach (['meta_title', 'meta_title_ar', 'meta_title_bn'] as $field) {
                $table->string($field, 70)->nullable();
            }
            foreach (['meta_description', 'meta_description_ar', 'meta_description_bn'] as $field) {
                $table->string($field, 170)->nullable();
            }
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->unsignedInteger('read_time')->default(3);
            $table->timestamps();
        });
        Schema::create('product_details', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->text('detail');
            $table->text('detail_ar')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
        Schema::create('product_colors', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->string('name');
            $table->string('name_ar')->nullable();
            $table->string('hex');
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
        Schema::create('product_specifications', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->string('label');
            $table->string('label_ar')->nullable();
            $table->string('value');
            $table->string('value_ar')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
        Schema::create('product_faqs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->text('question');
            $table->text('question_ar')->nullable();
            $table->text('answer');
            $table->text('answer_ar')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
    }
}
