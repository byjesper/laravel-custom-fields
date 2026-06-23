<?php

namespace ByJesper\LaravelCustomFields\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Description('Publish custom fields configuration and migrations.')]
#[Signature('custom-fields:install')]
class InstallCommand extends Command
{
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
