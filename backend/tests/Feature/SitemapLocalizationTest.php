<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SitemapLocalizationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->string('slug')->unique();
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
        Schema::create('brands', function (Blueprint $table): void {
            $table->id();
            $table->string('slug')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('posts', function (Blueprint $table): void {
            $table->id();
            $table->string('slug')->unique();
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropAllTables();

        parent::tearDown();
    }

    public function test_sitemap_lists_self_referencing_english_and_arabic_urls_with_reciprocal_alternates(): void
    {
        $response = $this->get('/sitemap.xml');

        $response->assertOk()
            ->assertSee('<loc>https://artisanleatherom.com/blog</loc>', escape: false)
            ->assertSee('<loc>https://artisanleatherom.com/blog?lang=ar</loc>', escape: false)
            ->assertSee('hreflang="en" href="https://artisanleatherom.com/blog"', escape: false)
            ->assertSee('hreflang="ar" href="https://artisanleatherom.com/blog?lang=ar"', escape: false)
            ->assertSee('hreflang="x-default" href="https://artisanleatherom.com/blog"', escape: false);
    }
}

