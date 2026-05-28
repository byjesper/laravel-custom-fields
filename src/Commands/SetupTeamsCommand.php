<?php

namespace Yezper\LaravelCustomFields\Commands;

class SetupTeamsCommand extends WritesContextMigrationCommand
{
    protected $signature = 'custom-fields:setup-teams';

    protected $description = 'Generate an additive migration for custom fields team support.';

    protected function contextKey(): string
    {
        return 'teams';
    }
}
