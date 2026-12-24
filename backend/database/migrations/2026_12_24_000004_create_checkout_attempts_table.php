<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('checkout_attempts', function (Blueprint $table) {
            $table->char('key_hash', 64)->primary();
            $table->char('owner_hash', 64);
            $table->char('fingerprint', 64);
            $table->json('result')->nullable();
            $table->timestamp('created_at');
        });
    }
};
