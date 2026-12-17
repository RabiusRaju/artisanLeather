<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('utm_term')->nullable()->after('utm_campaign');
            $table->string('utm_content')->nullable()->after('utm_term');
            $table->string('gclid')->nullable()->after('utm_content');
            $table->string('fbclid')->nullable()->after('gclid');
            $table->string('payment_status', 20)->default('unpaid')->after('payment_method');
            $table->timestamp('revenue_confirmed_at')->nullable()->after('payment_status');
            $table->timestamp('purchase_tracked_at')->nullable()->after('revenue_confirmed_at');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'utm_term', 'utm_content', 'gclid', 'fbclid', 'payment_status',
                'revenue_confirmed_at', 'purchase_tracked_at',
            ]);
        });
    }
};
