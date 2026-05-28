<?php

namespace Yezper\LaravelCustomFields\Commands;

use Illuminate\Console\Command;

class InstallCommand extends Command
{
    protected $signature = 'custom-fields:install';

    protected $description = 'Publish custom fields configuration and migrations.';

    public function handle(): int
    {
        $this->call('vendor:publish', [
            '--tag' => 'custom-fields-config',
            '--force' => false,
        ]);

        $this->call('vendor:publish', [
            '--tag' => 'custom-fields-migrations',
            '--force' => false,
        ]);

        return self::SUCCESS;
    }
}
