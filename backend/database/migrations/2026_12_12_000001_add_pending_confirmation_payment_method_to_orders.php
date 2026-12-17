<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE orders MODIFY payment_method ENUM('cod', 'bank', 'whatsapp', 'pending_confirmation') NOT NULL DEFAULT 'cod'");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::table('orders')
                ->where('payment_method', 'pending_confirmation')
                ->update(['payment_method' => 'whatsapp']);

            DB::statement("ALTER TABLE orders MODIFY payment_method ENUM('cod', 'bank', 'whatsapp') NOT NULL DEFAULT 'cod'");
        }
    }
};
