<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMetaConversionRequest;
use App\Services\MetaConversionsService;
use Illuminate\Http\JsonResponse;

class MetaConversionController extends Controller
{
    public function __invoke(StoreMetaConversionRequest $request, MetaConversionsService $service): JsonResponse
    {
        $validated = $request->validated();
        $event = $service->queue($validated['event_name'], $validated['event_id'], [
            'event_source_url' => $validated['event_source_url'],
            'client_ip_address' => $request->ip(),
            'client_user_agent' => $request->userAgent(),
            'fbp' => $validated['fbp'] ?? null,
            'fbc' => $validated['fbc'] ?? null,
            'custom_data' => $validated['custom_data'] ?? null,
            'test_event' => $service->isControlledTestSession($request->header('X-Meta-Test-Session')),
        ]);

        return response()->json([
            'accepted' => true,
            'queued' => $event !== null,
        ], 202);
    }
}
