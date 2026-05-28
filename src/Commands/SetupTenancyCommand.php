<?php

namespace Yezper\LaravelCustomFields\Commands;

class SetupTenancyCommand extends WritesContextMigrationCommand
{
    protected $signature = 'custom-fields:setup-tenancy';

    protected $description = 'Generate an additive migration for custom fields tenant support.';

    protected function contextKey(): string
    {
        return 'tenancy';
    }
}
