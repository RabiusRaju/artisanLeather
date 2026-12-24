<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LegalCrawlerTest extends TestCase
{
    public function test_localized_legal_html_and_indexing_policy(): void
    {
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        Schema::create('legal_pages', function (Blueprint $table) {
            $table->string('slug');
            $table->string('title');
            $table->string('title_ar');
            $table->json('sections');
        });
        foreach (['returns', 'privacy', 'terms'] as $slug) {
            DB::table('legal_pages')->insert([
                'slug' => $slug, 'title' => 'Policy', 'title_ar' => 'السياسة',
                'sections' => json_encode([['body' => 'English text', 'body_ar' => 'النص العربي']]),
            ]);
            foreach (['', '?lang=ar'] as $query) {
                $response = $this->withHeader('User-Agent', 'Googlebot')->get('/prerender/'.$slug.$query);
                $response->assertOk()->assertSee($query ? 'النص العربي' : 'English text')
                    ->assertSee('rel="canonical" href="https://artisanleatherom.com/'.$slug.$query.'"', false)
                    ->assertSee($query ? 'dir="rtl"' : 'dir="ltr"', false);
                $this->assertSame(1, substr_count($response->getContent(), '<h1>'));
                $base = 'https://artisanleatherom.com/'.$slug;
                foreach (['en' => $base, 'ar' => $base.'?lang=ar', 'x-default' => $base] as $locale => $target) {
                    $response->assertSee('hreflang="'.$locale.'" href="'.$target.'"', false);
                }
                $response->assertSee('name="description" content="', false);
                $this->assertSame($slug !== 'returns', str_contains($response->getContent(), 'noindex'));
            }
        }
    }
}
