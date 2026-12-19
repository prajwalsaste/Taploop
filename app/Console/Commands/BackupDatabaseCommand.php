<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class BackupDatabaseCommand extends Command
{
    protected $signature = 'taploop:backup-db {--path= : Override backup output directory}';

    protected $description = 'Create an atomic MySQL dump backup of taploop_db and prune expired local archives.';

    public function handle(): int
    {
        if (config('database.default') !== 'mysql') {
            $this->warn('Active connection is not mysql; skipping mysqldump.');

            return self::SUCCESS;
        }

        $dumpBin = $this->resolveDumpBinary();
        if (! $dumpBin) {
            $this->error('mysqldump binary not found.');

            return self::FAILURE;
        }

        $dir = (string) ($this->option('path') ?: config('taploop.backups.path', storage_path('app/backups')));
        File::ensureDirectoryExists($dir);

        $conn = config('database.connections.mysql');
        $dbName = (string) ($conn['database'] ?? '');
        $host = (string) ($conn['host'] ?? '127.0.0.1');
        $port = (string) ($conn['port'] ?? '3306');
        $user = (string) ($conn['username'] ?? '');
        $pass = (string) ($conn['password'] ?? '');

        $stamp = now('Asia/Kolkata')->format('Ymd_His');
        $outFile = rtrim($dir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . "{$dbName}_{$stamp}.sql";

        $tmpDefaults = tempnam(sys_get_temp_dir(), 'tlbkp_');
        file_put_contents($tmpDefaults, "[client]\nuser={$user}\npassword=\"{$pass}\"\nhost={$host}\nport={$port}\n");

        try {
            $cmd = sprintf(
                '"%s" --defaults-extra-file="%s" --single-transaction --quick --routines --triggers --result-file="%s" "%s" 2>&1',
                $dumpBin,
                $tmpDefaults,
                $outFile,
                $dbName
            );
            exec($cmd, $output, $code);

            if ($code !== 0 || ! file_exists($outFile) || filesize($outFile) === 0) {
                $this->error('MySQL backup failed: ' . implode(' ', $output));

                return self::FAILURE;
            }
        } finally {
            @unlink($tmpDefaults);
        }

        $retentionDays = max(1, (int) config('taploop.backups.retention_days', 14));
        $cutoff = now()->subDays($retentionDays)->getTimestamp();
        foreach (glob(rtrim($dir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . "{$dbName}_*.sql") ?: [] as $existing) {
            if (filemtime($existing) < $cutoff) {
                @unlink($existing);
            }
        }

        $kb = round(filesize($outFile) / 1024, 1);
        $this->info("Backup created: {$outFile} ({$kb} KB)");

        return self::SUCCESS;
    }

    private function resolveDumpBinary(): ?string
    {
        $candidates = [
            'C:\\Program Files\\MySQL\\MySQL Server 8.0\\bin\\mysqldump.exe',
            'mysqldump',
        ];
        foreach ($candidates as $path) {
            if ($path === 'mysqldump' || file_exists($path)) {
                return $path;
            }
        }

        return null;
    }
}

