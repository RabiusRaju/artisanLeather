<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CollectionCanonicalTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->boolean('is_active')->default(true);
        });
    }

    protected function tearDown(): void
    {
        Schema::dropAllTables();

        parent::tearDown();
    }

    public function test_arabic_collection_uses_existing_language_neutral_canonical(): void
    {
        $this->withHeader('User-Agent', 'Googlebot')
            ->get('/prerender/collections?lang=ar')
            ->assertOk()
            ->assertSee(
                '<link rel="canonical" href="https://artisanleatherom.com/collections" />',
                escape: false,
            );
    }
}
