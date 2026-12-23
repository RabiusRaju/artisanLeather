<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table): void {
            $table->text('selection_guide')->nullable()->after('description_ar');
            $table->text('selection_guide_ar')->nullable()->after('selection_guide');
            $table->json('related_links')->nullable()->after('selection_guide_ar');
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table): void {
            $table->dropColumn(['selection_guide', 'selection_guide_ar', 'related_links']);
        });
    }
};
