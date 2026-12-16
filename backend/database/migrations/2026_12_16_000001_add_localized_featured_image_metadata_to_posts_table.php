<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table): void {
            $table->string('featured_image_alt_ar', 125)->nullable()->after('featured_image_alt');
            $table->string('featured_image_alt_bn', 125)->nullable()->after('featured_image_alt_ar');
            $table->text('featured_image_caption')->nullable()->after('featured_image_alt_bn');
            $table->text('featured_image_caption_ar')->nullable()->after('featured_image_caption');
            $table->text('featured_image_caption_bn')->nullable()->after('featured_image_caption_ar');
            $table->string('featured_image_source', 30)->nullable()->after('featured_image_caption_bn');
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table): void {
            $table->dropColumn([
                'featured_image_alt_ar',
                'featured_image_alt_bn',
                'featured_image_caption',
                'featured_image_caption_ar',
                'featured_image_caption_bn',
                'featured_image_source',
            ]);
        });
    }
};
