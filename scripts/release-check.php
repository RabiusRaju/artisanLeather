<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Invoked from the production backend directory. Emit no raw settings or exceptions.
ini_set('display_errors', '0');
ob_start();
try {
    require 'vendor/autoload.php';
    $app = require 'bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();
    $check = static function ($ok) {
        if (! $ok) {
            throw new RuntimeException;
        }
    };
    $check($app->environment('production') && DB::connection()->getDriverName() === 'mysql');
    $check(DB::selectOne('SELECT DATABASE() AS db')->db === 'artisan_leather');
    $check(config('services.meta_capi.enabled') === false && config('services.meta_capi.purchase_enabled') === false);
    $check((string) config('services.meta_capi.pixel_id') === '1391039476332850');
    $check(DB::table('products')->count() === 93);
    $check(DB::table('posts')->where('is_published', 1)->where('published_at', '<=', now())->count() === 56);
    $check(DB::table('information_schema.tables')->where('table_schema', 'artisan_leather')
        ->where('table_type', 'BASE TABLE')->where('engine', '!=', 'InnoDB')->doesntExist());
    $name = '2026_12_24_000004_create_checkout_attempts_table';
    $files = array_map(fn ($file) => basename($file, '.php'), glob('database/migrations/*.php'));
    $ran = DB::table('migrations')->pluck('migration')->all();
    $exists = Schema::hasTable('checkout_attempts');
    $check(count(array_keys($ran, $name, true)) === (int) $exists);
    $check($files && $ran && ! array_diff($files, $ran, [$name]));
    $incoming = glob(__DIR__.'/backend/database/migrations/*.php');
    $check($incoming && ! array_diff(array_map(fn ($f) => basename($f, '.php'), $incoming), $ran, [$name]));
    if ($exists) {
        $check(Schema::getColumnListing('checkout_attempts') === ['key_hash', 'owner_hash', 'fingerprint', 'result', 'created_at']);
        $check(Schema::hasIndex('checkout_attempts', ['key_hash'], 'primary'));
    }
    if (($argv[1] ?? '') === 'ready') {
        $check($exists && in_array($name, $files, true));
        $check(config('checkout.public_methods') === ['cod', 'whatsapp', 'pending_confirmation']);
    }
    ob_end_clean();
    echo $exists ? 'ran' : 'absent';
} catch (Throwable) {
    ob_end_clean();
    exit(1);
}
