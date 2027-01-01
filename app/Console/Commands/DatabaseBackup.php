<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

class DatabaseBackup extends Command
{
    protected $signature = 'database:backup {--keep=14 : Number of daily backup files to retain}';

    protected $description = 'Create a MySQL database backup in storage/app/backups and prune old ones';

    public function handle(): int
    {
        $database = (string) config('database.connections.mysql.database');
        $username = (string) config('database.connections.mysql.username');
        $password = (string) config('database.connections.mysql.password');
        $host = (string) config('database.connections.mysql.host');
        $port = (string) config('database.connections.mysql.port');

        $directory = storage_path('app/backups');
        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $file = $directory.'/jajanin-aja-'.now()->format('Y-m-d-His').'-'.Str::random(6).'.sql';

        // Write a temporary defaults file so the password is never exposed in
        // the process list (visible via `ps aux`).
        $tempFile = tempnam(sys_get_temp_dir(), 'mysql_backup_');
        file_put_contents($tempFile, implode("\n", [
            '[client]',
            'password='.$password,
        ]));
        chmod($tempFile, 0600);

        try {
            $command = [
                'mysqldump',
                '--defaults-extra-file='.$tempFile,
                '--host='.$host,
                '--port='.$port,
                '--user='.$username,
                '--single-transaction',
                '--routines',
                '--triggers',
                $database,
            ];

            $result = Process::run($command);
        } finally {
            @unlink($tempFile);
        }

        if (! $result->successful()) {
            $this->error($result->errorOutput());

            return self::FAILURE;
        }

        file_put_contents($file, $result->output());
        $this->info('Backup created: '.$file);

        $this->pruneOldBackups($directory, (int) $this->option('keep'));

        return self::SUCCESS;
    }

    private function pruneOldBackups(string $directory, int $keep): void
    {
        $files = glob($directory.'/jajanin-aja-*.sql');

        if ($files === false || count($files) <= $keep) {
            return;
        }

        // Sort oldest first.
        sort($files);

        $toDelete = array_slice($files, 0, count($files) - $keep);

        foreach ($toDelete as $old) {
            @unlink($old);
            $this->line('Pruned old backup: '.$old);
        }
    }
}
