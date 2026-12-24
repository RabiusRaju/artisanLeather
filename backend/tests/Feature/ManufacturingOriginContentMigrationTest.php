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
        Schema::create('categories', function (Blueprint $table): void {
            $table->id();
            $table->string('slug')->unique();
            $table->string('meta_title')->nullable();
            $table->string('meta_title_ar')->nullable();
            $table->text('meta_description')->nullable();
            $table->text('meta_description_ar')->nullable();
            $table->timestamps();
        });
        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->string('slug')->unique();
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->string('meta_title_ar')->nullable();
            $table->text('meta_description_ar')->nullable();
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

    public function test_p0_migration_corrects_arabic_footer_categories_and_g4_metadata(): void
    {
        DB::table('settings')->insert([
            'key' => 'footer.tagline_ar',
            'value' => 'صنع في سلطنة عمان',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('categories')->insert([
            'slug' => 'wallets',
            'meta_title' => 'Handcrafted Leather Wallets in Oman | Artisan Leather',
            'meta_title_ar' => 'محافظ جلدية مصنوعة يدوياً في عُمان | Artisan Leather',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('products')->insert([
            'id' => 7,
            'slug' => 'premium-g4-oil-print-leather-bifold-wallet',
            'meta_title' => 'Oil Pull-Up Leather Semi Long Wallet | Artisan Leather',
            'meta_description' => 'Wrong product copy.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $migration = require database_path('migrations/2026_12_23_000001_apply_competitor_audit_p0_content_corrections.php');
        $migration->up();

        $this->assertDatabaseHas('settings', [
            'key' => 'footer.tagline_ar',
            'value' => 'منتجات فاخرة من الجلد الطبيعي، مختارة بعناية لجودتها وتصميمها الخالد. علامة تجارية مقرها عُمان.',
        ]);
        $this->assertDatabaseHas('categories', [
            'slug' => 'wallets',
            'meta_title' => "Men's Leather Wallets, Delivered in Oman | Artisan Leather",
            'meta_title_ar' => 'محافظ جلد طبيعي رجالية بتوصيل في عُمان | أرتيزان ليذر',
        ]);
        $this->assertDatabaseHas('products', [
            'id' => 7,
            'slug' => 'premium-g4-oil-print-leather-bifold-wallet',
            'meta_title' => 'G4 Oil Print Leather Bifold Wallet | Artisan Leather',
        ]);
    }
}
