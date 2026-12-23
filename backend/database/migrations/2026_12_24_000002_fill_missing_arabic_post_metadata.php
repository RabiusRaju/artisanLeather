<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const POST_IDS = [40, 39, 38, 37, 36, 35, 34, 33, 32, 31, 30, 29, 28, 27, 26, 25, 24, 23, 22, 21, 20, 19, 18, 17, 16, 15, 14, 12, 10, 13, 3, 1, 5, 4, 6, 9, 7, 8, 11, 2];

    public function up(): void
    {
        DB::table('posts')
            ->whereIn('id', self::POST_IDS)
            ->where('is_published', true)
            ->orderBy('id')
            ->get(['id', 'title_ar', 'excerpt_ar', 'meta_title_ar', 'meta_description_ar'])
            ->each(function (object $post): void {
                $updates = [];

                if (blank($post->meta_title_ar) && filled($post->title_ar)) {
                    $updates['meta_title_ar'] = mb_substr(trim(strip_tags($post->title_ar)), 0, 70);
                }

                if (blank($post->meta_description_ar) && filled($post->excerpt_ar)) {
                    $updates['meta_description_ar'] = mb_substr(trim(strip_tags($post->excerpt_ar)), 0, 170);
                }

                if ($updates !== []) {
                    DB::table('posts')->where('id', $post->id)->update($updates);
                }
            });
    }

    public function down(): void
    {
        DB::table('posts')
            ->whereIn('id', self::POST_IDS)
            ->orderBy('id')
            ->get(['id', 'title_ar', 'excerpt_ar', 'meta_title_ar', 'meta_description_ar'])
            ->each(function (object $post): void {
                $updates = [];
                $generatedTitle = mb_substr(trim(strip_tags((string) $post->title_ar)), 0, 70);
                $generatedDescription = mb_substr(trim(strip_tags((string) $post->excerpt_ar)), 0, 170);

                if ($post->meta_title_ar === $generatedTitle) {
                    $updates['meta_title_ar'] = null;
                }

                if ($post->meta_description_ar === $generatedDescription) {
                    $updates['meta_description_ar'] = null;
                }

                if ($updates !== []) {
                    DB::table('posts')->where('id', $post->id)->update($updates);
                }
            });
    }
};
