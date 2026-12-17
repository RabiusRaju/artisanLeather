<?php

namespace App\Support;

use Illuminate\Database\ConnectionInterface;
use RuntimeException;

class StagingDatabaseGuard
{
    public function assertSafe(ConnectionInterface $connection): void
    {
        $config = $connection->getConfig();
        $expected = [
            'environment' => app()->environment(),
            'database' => $config['database'] ?? null,
            'host' => $config['host'] ?? null,
            'port' => (string) ($config['port'] ?? ''),
            'username' => $config['username'] ?? null,
        ];

        if (! in_array($expected['environment'], ['staging', 'staging.local'], true) || array_diff_assoc($expected, [
            'environment' => $expected['environment'],
            'database' => 'artisan_leather_staging',
            'host' => '127.0.0.1',
            'port' => '13306',
            'username' => 'artisan_content_staging',
        ]) !== []) {
            throw new RuntimeException('Refusing content import: the connection is not the approved local SSH tunnel and staging-only database identity.');
        }

        $actual = $connection->selectOne('SELECT DATABASE() AS database_name');
        if (($actual->database_name ?? null) !== 'artisan_leather_staging') {
            throw new RuntimeException('Refusing content import: connected database identity is not artisan_leather_staging.');
        }
    }
}
