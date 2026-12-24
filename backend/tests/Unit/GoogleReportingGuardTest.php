<?php

namespace Tests\Unit;

use App\Jobs\Analytics\SyncGoogleAnalyticsJob;
use App\Jobs\Analytics\SyncSearchConsoleJob;
use App\Services\Analytics\GoogleAnalyticsService;
use App\Services\Analytics\SearchConsoleService;
use RuntimeException;
use Tests\TestCase;

class GoogleReportingGuardTest extends TestCase
{
    public function test_disabled_ga4_reporting_does_not_resolve_credentials(): void
    {
        config()->set('services.google.reporting_enabled', false);
        app()->bind(GoogleAnalyticsService::class, fn () => throw new RuntimeException('must not resolve'));

        (new SyncGoogleAnalyticsJob)->handle();

        $this->assertTrue(true);
    }

    public function test_disabled_search_console_reporting_does_not_resolve_credentials(): void
    {
        config()->set('services.google.reporting_enabled', false);
        app()->bind(SearchConsoleService::class, fn () => throw new RuntimeException('must not resolve'));

        (new SyncSearchConsoleJob)->handle();

        $this->assertTrue(true);
    }
}
