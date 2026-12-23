<?php

namespace App\Services;

class MetaCapiConfiguration
{
    public function deliveryEnabled(): bool
    {
        return (bool) config('services.meta_capi.enabled') && $this->issues() === [];
    }

    public function purchaseEnabled(): bool
    {
        return $this->deliveryEnabled() && (bool) config('services.meta_capi.purchase_enabled');
    }

    public function controlledTestingEnabled(): bool
    {
        return config('app.env') !== 'production'
            && filled(config('services.meta_capi.test_event_code'))
            && filled(config('services.meta_capi.test_session_token'));
    }

    public function issues(): array
    {
        $issues = [];
        $pixelId = (string) config('services.meta_capi.pixel_id');
        $version = (string) config('services.meta_capi.graph_api_version');
        $testCode = (string) config('services.meta_capi.test_event_code');
        $testToken = (string) config('services.meta_capi.test_session_token');

        if (! preg_match('/^\d{5,20}$/', $pixelId)) {
            $issues[] = 'invalid_pixel_id';
        }

        if (blank(config('services.meta_capi.access_token'))) {
            $issues[] = 'missing_access_token';
        }

        if (! preg_match('/^v\d+\.\d+$/', $version)) {
            $issues[] = 'invalid_graph_api_version';
        }

        if (config('app.env') === 'production' && ($testCode !== '' || $testToken !== '')) {
            $issues[] = 'production_test_configuration_present';
        } elseif (($testCode === '') !== ($testToken === '')) {
            $issues[] = 'incomplete_test_configuration';
        }

        return $issues;
    }
}
