<?php

namespace ByJesper\LaravelCustomFields\Support;

class Context
{
    public function __construct(
        public readonly ?string $tenantId = null,
        public readonly ?string $teamId = null,
    ) {}

    /** @return array<string, string> */
    public function attributes(): array
    {
        return array_filter([
            config('custom-fields.tenancy.column', 'tenant_id') => $this->tenantId,
            config('custom-fields.teams.column', 'team_id') => $this->teamId,
        ], fn (?string $value): bool => $value !== null);
    }
}
