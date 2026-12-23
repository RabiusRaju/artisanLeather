<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('meta_conversion_events', function (Blueprint $table): void {
            $table->string('transaction_id', 100)->nullable()->unique()->after('event_name');
        });
    }

    public function down(): void
    {
        Schema::table('meta_conversion_events', function (Blueprint $table): void {
            $table->dropUnique(['transaction_id']);
            $table->dropColumn('transaction_id');
        });
    }
};
