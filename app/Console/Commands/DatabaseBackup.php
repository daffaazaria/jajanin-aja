<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

class DatabaseBackup extends Command
{
    protected $signature = 'database:backup';

    protected $description = 'Create a MySQL database backup in storage/app/backups';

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
        $command = [
            'mysqldump',
            '--host='.$host,
            '--port='.$port,
            '--user='.$username,
            '--password='.$password,
            '--single-transaction',
            '--routines',
            '--triggers',
            $database,
        ];
        $result = Process::run($command);
        if (! $result->successful()) {
            $this->error($result->errorOutput());

            return self::FAILURE;
        }
        file_put_contents($file, $result->output());
        $this->info('Backup created: '.$file);

        return self::SUCCESS;
    }
}
