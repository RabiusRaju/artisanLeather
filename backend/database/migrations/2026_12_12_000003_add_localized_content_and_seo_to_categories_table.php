<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->text('description')->nullable()->after('slug');
            $table->text('description_ar')->nullable()->after('description');
            $table->string('image_alt_ar', 125)->nullable()->after('image_alt');
            $table->string('meta_title')->nullable()->after('image_alt_ar');
            $table->string('meta_title_ar')->nullable()->after('meta_title');
            $table->text('meta_description')->nullable()->after('meta_title_ar');
            $table->text('meta_description_ar')->nullable()->after('meta_description');
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn([
                'description',
                'description_ar',
                'image_alt_ar',
                'meta_title',
                'meta_title_ar',
                'meta_description',
                'meta_description_ar',
            ]);
        });
    }
};
