<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class DeployChecklist extends Command
{
    protected $signature = 'deploy:checklist';

    protected $description = 'Run pre-deploy checks and print a production readiness checklist';

    public function handle(): int
    {
        $this->newLine();
        $this->line('<fg=yellow;options=bold>Jajanin Aja — Production Deploy Checklist</>');
        $this->newLine();

        $passed = 0;
        $failed = 0;

        $check = function (string $label, bool $ok, string $hint = '') use (&$passed, &$failed): void {
            if ($ok) {
                $this->line(" <fg=green>✓</> {$label}");
                $passed++;
            } else {
                $this->line(" <fg=red>✗</> {$label}".($hint ? " — <fg=yellow>{$hint}</>" : ''));
                $failed++;
            }
        };

        // ── Environment ─────────────────────────────────────────────────────
        $this->line('<options=bold>Environment</>');
        $check('APP_ENV=production', app()->environment('production'), 'Set APP_ENV=production');
        $check('APP_DEBUG=false', ! config('app.debug'), 'Set APP_DEBUG=false');
        $check('APP_KEY set', ! empty(config('app.key')), 'Run: php artisan key:generate');
        $check('APP_URL is https', str_starts_with((string) config('app.url'), 'https'), 'APP_URL must start with https://');
        $this->newLine();

        // ── Database ────────────────────────────────────────────────────────
        $this->line('<options=bold>Database</>');
        $dbOk = true;
        try {
            DB::connection()->getPdo();
        } catch (\Throwable) {
            $dbOk = false;
        }
        $check('Database connection', $dbOk, 'Check DB_HOST / DB_DATABASE / DB_USERNAME / DB_PASSWORD');

        $pendingMigrations = false;
        try {
            $migrator = app('migrator');
            $ran = $migrator->getRepository()->getRan();
            $files = $migrator->getMigrationFiles(database_path('migrations'));
            $pending = array_diff(array_keys($files), $ran);
            $pendingMigrations = count($pending) > 0;
        } catch (\Throwable) {
            $pendingMigrations = true;
        }
        $check('No pending migrations', ! $pendingMigrations, 'Run: php artisan migrate --force');
        $this->newLine();

        // ── Queue & Scheduler ───────────────────────────────────────────────
        $this->line('<options=bold>Queue & Scheduler</>');
        $check('QUEUE_CONNECTION not sync', config('queue.default') !== 'sync', 'Set QUEUE_CONNECTION=database (or redis)');
        $check('failed_jobs table exists', $this->tableExists('failed_jobs'), 'Run: php artisan queue:failed-table && migrate');
        $this->line('  <fg=cyan>ℹ</> Start worker: composer run queue:work');
        $this->line('  <fg=cyan>ℹ</> Scheduler cron: * * * * * php artisan schedule:run >> /dev/null 2>&1');
        $this->newLine();

        // ── Broadcasting (Reverb) ───────────────────────────────────────────
        $this->line('<options=bold>Broadcasting</>');
        $check('BROADCAST_CONNECTION=reverb', config('broadcasting.default') === 'reverb', 'Set BROADCAST_CONNECTION=reverb');
        $check('REVERB_APP_KEY set', ! empty(config('broadcasting.connections.reverb.key')), 'Set REVERB_APP_KEY');
        $check('REVERB_APP_SECRET set', ! empty(config('broadcasting.connections.reverb.secret')), 'Set REVERB_APP_SECRET');
        $this->line('  <fg=cyan>ℹ</> Start Reverb: php artisan reverb:start --host=0.0.0.0 --port=8080');
        $this->newLine();

        // ── Web Push (VAPID) ────────────────────────────────────────────────
        $this->line('<options=bold>Web Push (VAPID)</>');
        $check('VAPID_PUBLIC_KEY set', ! empty(config('services.vapid.public_key')), 'Run: php artisan webpush:vapid');
        $check('VAPID_PRIVATE_KEY set', ! empty(config('services.vapid.private_key')), 'Run: php artisan webpush:vapid');
        $check('VAPID_SUBJECT set', ! empty(config('services.vapid.subject')), 'Set VAPID_SUBJECT=mailto:...');
        $this->newLine();

        // ── Payment ─────────────────────────────────────────────────────────
        $this->line('<options=bold>Payment (Midtrans)</>');
        $check('MIDTRANS_SERVER_KEY set', ! empty(config('services.midtrans.server_key', env('MIDTRANS_SERVER_KEY'))), 'Set MIDTRANS_SERVER_KEY');
        $check('MIDTRANS_IS_PRODUCTION=true', (bool) env('MIDTRANS_IS_PRODUCTION', false), 'Set MIDTRANS_IS_PRODUCTION=true');
        $this->newLine();

        // ── Storage ─────────────────────────────────────────────────────────
        $this->line('<options=bold>Storage</>');
        $storageLinkExists = is_link(public_path('storage'));
        $check('Storage symlink exists', $storageLinkExists, 'Run: php artisan storage:link');
        $check('storage/app/public writable', is_writable(storage_path('app/public')), 'Fix storage permissions');
        $check('storage/app/backups exists', is_dir(storage_path('app/backups')), 'Will be created on first backup');
        $this->newLine();

        // ── Error Monitoring ────────────────────────────────────────────────
        $this->line('<options=bold>Error Monitoring</>');
        $check('SENTRY_LARAVEL_DSN set', ! empty(env('SENTRY_LARAVEL_DSN')), 'Set SENTRY_LARAVEL_DSN for production error tracking');
        $this->newLine();

        // ── Session & Security ──────────────────────────────────────────────
        $this->line('<options=bold>Session & Security</>');
        $check('SESSION_DRIVER not array/file', ! in_array(config('session.driver'), ['array'], true), 'Use database or redis');
        $check('SESSION_SECURE_COOKIE matches HTTPS', ! app()->environment('production') || config('session.secure'), 'Set SESSION_SECURE_COOKIE=true');
        $this->newLine();

        // ── Cache ───────────────────────────────────────────────────────────
        $this->line('<options=bold>Build & Cache</>');
        $this->line('  <fg=cyan>ℹ</> Run before deploy:');
        $this->line('       composer install --no-dev --optimize-autoloader');
        $this->line('       npm run build');
        $this->line('       php artisan config:cache');
        $this->line('       php artisan route:cache');
        $this->line('       php artisan view:cache');
        $this->newLine();

        // ── Health Check ────────────────────────────────────────────────────
        $this->line('<options=bold>Health</>');
        $this->line('  <fg=cyan>ℹ</> Health endpoint: GET /up');
        $this->newLine();

        // ── Summary ─────────────────────────────────────────────────────────
        $color = $failed === 0 ? 'green' : 'red';
        $this->line("<fg={$color};options=bold>Result: {$passed} passed, {$failed} failed</>");
        $this->newLine();

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function tableExists(string $table): bool
    {
        try {
            return DB::getSchemaBuilder()->hasTable($table);
        } catch (\Throwable) {
            return false;
        }
    }
}
