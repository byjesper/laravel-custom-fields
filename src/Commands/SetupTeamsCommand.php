<?php

namespace ByJesper\LaravelCustomFields\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;

#[Description('Generate an additive migration for custom fields team support.')]
#[Signature('custom-fields:setup-teams')]
class SetupTeamsCommand extends WritesContextMigrationCommand
{
    protected function contextKey(): string
    {
        return 'teams';
    }
}
