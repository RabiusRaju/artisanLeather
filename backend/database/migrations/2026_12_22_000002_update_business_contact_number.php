<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('settings')
            ->where('key', 'business.phone')
            ->update([
                'value' => '+968 77057472',
                'updated_at' => now(),
            ]);

        DB::table('settings')
            ->where('key', 'business.whatsapp')
            ->update([
                'value' => '96877057472',
                'updated_at' => now(),
            ]);

        $this->clearBusinessContactCache();
    }

    public function down(): void
    {
        DB::table('settings')
            ->where('key', 'business.phone')
            ->where('value', '+968 77057472')
            ->update([
                'value' => '+968 92408246',
                'updated_at' => now(),
            ]);

        DB::table('settings')
            ->where('key', 'business.whatsapp')
            ->where('value', '96877057472')
            ->update([
                'value' => '96892408246',
                'updated_at' => now(),
            ]);

        $this->clearBusinessContactCache();
    }

    private function clearBusinessContactCache(): void
    {
        Cache::forget('setting:business.phone');
        Cache::forget('setting:business.whatsapp');
        Cache::forget('settings:group:business');
    }
};
