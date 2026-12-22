<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\MetaCatalogFeed;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MetaCatalogFeedController extends Controller
{
    public function __invoke(MetaCatalogFeed $feed): StreamedResponse
    {
        return response()->stream(function () use ($feed): void {
            $output = fopen('php://output', 'wb');

            if ($output === false) {
                return;
            }

            fputcsv($output, MetaCatalogFeed::HEADERS, ',', '"', '', "\r\n");

            Product::query()
                ->with(['brand', 'category', 'images', 'stock'])
                ->where('is_active', true)
                ->orderBy('id')
                ->chunkById(200, function ($products) use ($feed, $output): void {
                    foreach ($products as $product) {
                        $row = $feed->row($product);

                        if ($row === null) {
                            Log::warning('Meta catalog omitted an incomplete public product.', [
                                'product_id' => $product->getKey(),
                            ]);

                            continue;
                        }

                        fputcsv($output, $row, ',', '"', '', "\r\n");
                    }
                });

            fclose($output);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'inline; filename="artisan-leather-meta-catalog.csv"',
            'Cache-Control' => 'public, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
