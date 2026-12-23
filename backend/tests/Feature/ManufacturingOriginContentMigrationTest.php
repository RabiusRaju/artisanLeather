<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ManufacturingOriginContentMigrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('settings', function (Blueprint $table): void {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('settings');

        parent::tearDown();
    }

    public function test_it_corrects_only_exact_outdated_business_claims(): void
    {
        DB::table('settings')->insert([
            [
                'key' => 'footer.tagline',
                'value' => 'Premium handcrafted leather goods. Made in Oman. Delivered across the GCC.',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'about.story.p2',
                'value' => 'Owner-approved custom partner information.',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $migration = require database_path('migrations/2026_12_22_000002_correct_manufacturing_origin_content.php');
        $migration->up();

        $this->assertDatabaseHas('settings', [
            'key' => 'footer.tagline',
            'value' => 'Premium genuine leather goods. Carefully selected for quality and timeless design. Based in Oman.',
        ]);
        $this->assertDatabaseHas('settings', [
            'key' => 'about.story.p2',
            'value' => 'Owner-approved custom partner information.',
        ]);
    }
}
