<?php

namespace App\Http\Requests;

use App\Services\MetaConversionsService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreMetaConversionRequest extends FormRequest
{
    private const PUBLIC_EVENTS = [
        'PageView',
        'ViewContent',
        'AddToCart',
        'AddToWishlist',
        'InitiateCheckout',
        'AddPaymentInfo',
        'Contact',
    ];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'consent' => ['accepted'],
            'event_name' => ['required', Rule::in(array_intersect(self::PUBLIC_EVENTS, MetaConversionsService::EVENTS))],
            'event_id' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9._:-]+$/'],
            'event_source_url' => [
                'required',
                'url:https',
                'max:2048',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $host = mb_strtolower((string) parse_url((string) $value, PHP_URL_HOST));
                    $allowed = match (config('app.env')) {
                        'production' => ['artisanleatherom.com', 'www.artisanleatherom.com'],
                        'staging' => ['staging.artisanleatherom.com'],
                        default => ['artisanleatherom.com', 'www.artisanleatherom.com', 'staging.artisanleatherom.com'],
                    };
                    if (! in_array($host, $allowed, true)) {
                        $fail('The event source URL must be an Artisan Leather storefront URL.');
                    }
                },
            ],
            'fbp' => ['nullable', 'string', 'max:255'],
            'fbc' => ['nullable', 'string', 'max:255'],
            'custom_data' => ['nullable', 'array:currency,value,content_type,content_ids,contents,content_name,content_category,num_items'],
            'custom_data.currency' => ['nullable', 'string', 'size:3', 'regex:/^[A-Z]{3}$/'],
            'custom_data.value' => ['nullable', 'numeric', 'min:0'],
            'custom_data.content_type' => ['nullable', Rule::in(['product'])],
            'custom_data.content_ids' => ['nullable', 'array', 'max:100'],
            'custom_data.content_ids.*' => ['string', 'max:50', 'regex:/^\d+$/'],
            'custom_data.contents' => ['nullable', 'array', 'max:100'],
            'custom_data.contents.*' => ['array:id,quantity,item_price'],
            'custom_data.contents.*.id' => ['required_with:custom_data.contents', 'string', 'max:50', 'regex:/^\d+$/'],
            'custom_data.contents.*.quantity' => ['nullable', 'numeric', 'min:1'],
            'custom_data.contents.*.item_price' => ['nullable', 'numeric', 'min:0'],
            'custom_data.content_name' => ['nullable', 'string', 'max:255'],
            'custom_data.content_category' => ['nullable', 'string', 'max:255'],
            'custom_data.num_items' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            $contentIds = array_map('strval', $this->input('custom_data.content_ids', []));
            $contents = $this->input('custom_data.contents', []);
            $contentsIds = array_map(fn (array $item): string => (string) ($item['id'] ?? ''), $contents);

            if ($contentIds !== [] && $contents !== [] && $contentIds !== $contentsIds) {
                $validator->errors()->add(
                    'custom_data.contents',
                    'Content IDs must exactly match the catalog product IDs in contents.',
                );
            }
        }];
    }
}
