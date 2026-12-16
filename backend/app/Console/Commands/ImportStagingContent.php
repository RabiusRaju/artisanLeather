<?php

namespace App\Console\Commands;

use App\Services\StagingContentImporter;
use App\Support\StagingDatabaseGuard;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use JsonException;
use Throwable;

class ImportStagingContent extends Command
{
    protected $signature = 'content:import-staging
        {type : product or post}
        {path : JSON file path}
        {--mode=replace : replace or partial}
        {--record-id= : Existing staging record ID for updates}
        {--category= : Product category ID or slug for new products}
        {--execute : Persist the transaction instead of dry-run rollback}';

    protected $description = 'Validate or import Product/Post JSON through the staging-only SSH tunnel';

    public function handle(StagingDatabaseGuard $guard, StagingContentImporter $importer): int
    {
        $type = strtolower((string) $this->argument('type'));
        if (! in_array($type, ['product', 'post'], true)) {
            return $this->outputFailure('type must be product or post.');
        }
        $path = realpath((string) $this->argument('path'));
        if (! $path || ! is_readable($path)) {
            return $this->outputFailure('JSON file is missing or unreadable.');
        }

        try {
            $guard->assertSafe(DB::connection());
            $payload = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
            if (! is_array($payload)) {
                return $this->outputFailure('JSON root must be an object.');
            }

            config([
                'mail.default' => 'log',
                'queue.default' => 'sync',
                'broadcasting.default' => 'null',
            ]);

            $result = $importer->import(
                $type,
                $payload,
                (string) $this->option('mode'),
                $this->option('record-id') ? (int) $this->option('record-id') : null,
                $this->option('category') ?: null,
                (bool) $this->option('execute'),
            );

            $this->info($result['executed'] ? 'STAGING WRITE COMPLETED' : 'DRY RUN PASSED — transaction rolled back');
            $this->table(['Type', 'Action', 'ID', 'Slug'], [[$result['type'], $result['action'], $result['id'], $result['slug']]]);
            foreach ($result['warnings'] as $warning) {
                $this->warn($warning);
            }

            return self::SUCCESS;
        } catch (JsonException $exception) {
            return $this->outputFailure('Invalid JSON: '.$exception->getMessage());
        } catch (Throwable $exception) {
            return $this->outputFailure($exception->getMessage());
        }
    }

    private function outputFailure(string $message): int
    {
        $this->error($message);

        return self::FAILURE;
    }
}
