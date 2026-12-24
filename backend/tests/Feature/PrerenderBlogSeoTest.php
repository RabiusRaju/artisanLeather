<?php

namespace Tests\Feature;

use App\Models\Post;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PrerenderBlogSeoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        activity()->disableLogging();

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
            $table->string('featured_image')->nullable();
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->string('meta_title_ar')->nullable();
            $table->text('meta_description_ar')->nullable();
            $table->string('meta_title_bn')->nullable();
            $table->text('meta_description_bn')->nullable();
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->unsignedInteger('read_time')->default(1);
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropAllTables();

        parent::tearDown();
    }

    public function test_article_uses_language_neutral_english_canonical_and_keeps_full_content(): void
    {
        $post = $this->publishedPost();

        $this->withHeader('User-Agent', 'Googlebot')
            ->get("/prerender/blog/{$post->slug}?lang=en")
            ->assertOk()
            ->assertSee('<link rel="canonical" href="https://artisanleatherom.com/blog/long-guide" />', escape: false)
            ->assertSee('final-paragraph-marker')
            ->assertSee('<link rel="alternate" hreflang="ar" href="https://artisanleatherom.com/blog/long-guide?lang=ar" />', escape: false);
    }

    public function test_arabic_article_is_rtl_and_self_canonical(): void
    {
        $post = $this->publishedPost();

        $this->withHeader('User-Agent', 'Googlebot')
            ->get("/prerender/blog/{$post->slug}?lang=ar")
            ->assertOk()
            ->assertSee('<html lang="ar" dir="rtl">', escape: false)
            ->assertSee('<link rel="canonical" href="https://artisanleatherom.com/blog/long-guide?lang=ar" />', escape: false)
            ->assertSee('الفقرة الأخيرة');
    }

    public function test_browser_route_check_and_arabic_metadata_backfill(): void
    {
        $post = $this->publishedPost();
        $this->get('/route-check/blog/long-guide?lang=ar')->assertNoContent();
        $this->get('/route-check/blog/not-real')->assertNotFound();
        $migration = require database_path('migrations/2026_12_24_000002_fill_missing_arabic_post_metadata.php');
        $migration->up();
        $this->assertSame($post->title_ar, $post->refresh()->meta_title_ar);
        $this->assertSame($post->excerpt_ar, $post->meta_description_ar);
        $migration->down();
        $this->assertNull($post->refresh()->meta_title_ar);
        $this->assertNull($post->meta_description_ar);
    }

    private function publishedPost(): Post
    {
        return Post::query()->create([
            'title' => 'Long Guide',
            'title_ar' => 'دليل طويل',
            'slug' => 'long-guide',
            'excerpt' => 'A complete guide.',
            'excerpt_ar' => 'دليل كامل.',
            'content' => '<h2>Start</h2><p>'.str_repeat('Detailed article content. ', 100).'</p><p>final-paragraph-marker</p>',
            'content_ar' => '<h2>البداية</h2><p>محتوى عربي كامل.</p><p>الفقرة الأخيرة</p>',
            'is_published' => true,
            'published_at' => now()->subDay(),
        ]);
    }
}

