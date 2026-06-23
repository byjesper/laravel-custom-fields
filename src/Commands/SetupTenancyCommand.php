<?php

namespace ByJesper\LaravelCustomFields\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;

#[Description('Generate an additive migration for custom fields tenant support.')]
#[Signature('custom-fields:setup-tenancy')]
class SetupTenancyCommand extends WritesContextMigrationCommand
{
    protected function contextKey(): string
    {
        return 'tenancy';
    }
}
