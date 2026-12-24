<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PhaseOneMigrationTest extends TestCase
{
    public function test_category_content_and_settings_are_guarded(): void
    {
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        Schema::create('categories', function (Blueprint $table) {
            $table->string('slug');
            $table->text('description_ar')->nullable();
        });
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key');
            $table->text('value');
        });
        DB::table('categories')->insert(['slug' => 'wallets']);
        DB::table('settings')->insert(['key' => 'homepage.seo.meta_title', 'value' => 'Owner edit']);
        $fields = require database_path('migrations/2026_12_24_000001_add_selection_content_to_categories_table.php');
        $copy = require database_path('migrations/2026_12_24_000003_apply_phase_one_seo_content.php');
        $fields->up();
        $copy->up();
        $this->assertNotEmpty(DB::table('categories')->value('selection_guide_ar'));
        $this->assertCount(2, json_decode(DB::table('categories')->value('related_links')));
        $this->assertSame('Owner edit', DB::table('settings')->value('value'));
        $copy->down();
        $this->assertNull(DB::table('categories')->value('selection_guide'));
        $fields->down();
        $this->assertFalse(Schema::hasColumn('categories', 'related_links'));
    }
}
