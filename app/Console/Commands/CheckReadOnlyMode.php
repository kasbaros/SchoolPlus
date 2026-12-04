<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class CheckReadOnlyMode extends Command
{
    protected $signature = 'read-only:status';
    protected $description = 'Check the current read-only mode status and configuration';

    public function handle(): int
    {
        $this->info('=== Read-Only Mode Status ===');
        $this->newLine();

        // Check if config file is loaded
        $config = config('read-only-mode');

        if (is_null($config)) {
            $this->error('Config file not loaded! Run: php artisan config:clear');
            return 1;
        }

        // Show current status
        $enabled = config('read-only-mode.enabled', false);
        $this->line('Enabled: ' . ($enabled ? '<fg=green>YES</>' : '<fg=red>NO</>'));
        $this->line('Message: ' . config('read-only-mode.message'));
        $this->line('Logging: ' . (config('read-only-mode.logging_enabled') ? 'YES' : 'NO'));

        $this->newLine();
        $this->info('=== Allowed Routes ===');
        $allowedNames = config('read-only-mode.allowed_route_names', []);
        foreach ($allowedNames as $name) {
            $this->line("  - {$name}");
        }

        $this->newLine();
        $this->info('=== Allowed Path Patterns ===');
        $allowedPatterns = config('read-only-mode.allowed_path_patterns', []);
        foreach ($allowedPatterns as $pattern) {
            $this->line("  - {$pattern}");
        }

        $this->newLine();
        $this->info('=== Environment Variable ===');
        $envValue = env('READ_ONLY_MODE');
        $this->line('READ_ONLY_MODE env: ' . ($envValue === null ? '<fg=yellow>NOT SET</>' : ($envValue ? 'true' : 'false')));

        if (!$enabled) {
            $this->newLine();
            $this->warn('To enable read-only mode:');
            $this->line('1. Add READ_ONLY_MODE=true to your .env file');
            $this->line('2. Run: php artisan config:clear');
            $this->line('3. Restart your web server/octane');
        }

        $this->newLine();
        $this->info('=== Static Error Page ===');
        $errorPage = public_path('errors/503.html');
        if (file_exists($errorPage)) {
            $this->line('503.html: <fg=green>EXISTS</> at ' . $errorPage);
        } else {
            $this->error('503.html: NOT FOUND at ' . $errorPage);
        }

        return 0;
    }
}
