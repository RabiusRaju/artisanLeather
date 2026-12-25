<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('size_guides', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->json('chart');
            $table->timestamps();
        });
        Schema::table('products', function (Blueprint $table) {
            $table->json('jacket')->nullable();
            $table->foreignId('size_guide_id')->nullable()->constrained()->restrictOnDelete();
        });
        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('sku', 64)->unique();
            $table->string('size', 32);
            $table->string('color', 80);
            $table->string('color_ar', 80);
            $table->decimal('price', 10, 3)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->unsignedInteger('quantity');
            $table->boolean('active');
            $table->boolean('available');
            $table->string('image')->nullable();
            $table->timestamps();
            $table->unique(['product_id', 'size', 'color']);
        });
        Schema::table('order_items', function (Blueprint $table) {
            $table->unsignedBigInteger('variant_id')->nullable();
            $table->string('variant_sku', 64)->nullable();
            $table->string('size', 32)->nullable();
            $table->string('color_ar', 80)->nullable();
            $table->text('measurements')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn(['variant_id', 'variant_sku', 'size', 'color_ar', 'measurements']));
        Schema::drop('product_variants');
        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('size_guide_id');
            $table->dropColumn('jacket');
        });
        Schema::drop('size_guides');
    }
};
