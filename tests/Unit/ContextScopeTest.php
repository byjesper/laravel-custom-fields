<?php

use ByJesper\LaravelCustomFields\Models\CustomFieldDefinition;
use ByJesper\LaravelCustomFields\Models\CustomFieldIndexValue;
use ByJesper\LaravelCustomFields\Scopes\ContextScope;
use ByJesper\LaravelCustomFields\Services\ContextResolver;
use ByJesper\LaravelCustomFields\Support\Context;
use Illuminate\Database\Eloquent\Model;

beforeEach(function (): void {
    config()->set('custom-fields.tenancy.enabled', false);
    config()->set('custom-fields.teams.enabled', false);

    Model::clearBootedModels();
});

it('scopes definition and index value reads to the resolved tenant and team context', function (): void {
    config()->set('custom-fields.tenancy.enabled', true);
    config()->set('custom-fields.teams.enabled', true);

    app()->bind(ContextResolver::class, fn (): ContextResolver => new class implements ContextResolver
    {
        public function current(): Context
        {
            return new Context(tenantId: 'tenant-1', teamId: 'team-1');
        }

        public function forModel(Model $model): Context
        {
            return new Context;
        }
    });

    Model::clearBootedModels();

    expect(CustomFieldDefinition::query()->toSql())
        ->toContain('"custom_field_definitions"."tenant_id" = ?')
        ->toContain('"custom_field_definitions"."team_id" = ?')
        ->and(CustomFieldDefinition::query()->getBindings())
        ->toBe(['tenant-1', 'team-1'])
        ->and(CustomFieldIndexValue::query()->toSql())
        ->toContain('"custom_field_index_values"."tenant_id" = ?')
        ->toContain('"custom_field_index_values"."team_id" = ?')
        ->and(CustomFieldIndexValue::query()->getBindings())
        ->toBe(['tenant-1', 'team-1'])
        ->and(CustomFieldDefinition::withoutGlobalScope(ContextScope::class)->toSql())
        ->not->toContain('tenant_id')
        ->not->toContain('team_id');
});

it('does not scope reads when context support is disabled', function (): void {
    app()->bind(ContextResolver::class, fn (): ContextResolver => new class implements ContextResolver
    {
        public function current(): Context
        {
            return new Context(tenantId: 'tenant-1', teamId: 'team-1');
        }

        public function forModel(Model $model): Context
        {
            return new Context;
        }
    });

    Model::clearBootedModels();

    expect(CustomFieldDefinition::query()->toSql())
        ->not->toContain('tenant_id')
        ->not->toContain('team_id');
});

it('fails closed when an enabled context cannot be resolved', function (): void {
    config()->set('custom-fields.tenancy.enabled', true);

    app()->bind(ContextResolver::class, fn (): ContextResolver => new class implements ContextResolver
    {
        public function current(): Context
        {
            return new Context;
        }

        public function forModel(Model $model): Context
        {
            return new Context;
        }
    });

    Model::clearBootedModels();

    expect(CustomFieldDefinition::query()->toSql())
        ->toContain('1 = 0')
        ->and(CustomFieldDefinition::query()->getBindings())
        ->toBe([]);
});

it('scopes only the enabled context dimensions', function (): void {
    config()->set('custom-fields.tenancy.enabled', true);
    config()->set('custom-fields.teams.enabled', false);

    app()->bind(ContextResolver::class, fn (): ContextResolver => new class implements ContextResolver
    {
        public function current(): Context
        {
            return new Context(tenantId: 'tenant-1', teamId: 'team-1');
        }

        public function forModel(Model $model): Context
        {
            return new Context;
        }
    });

    Model::clearBootedModels();

    expect(CustomFieldDefinition::query()->toSql())
        ->toContain('"custom_field_definitions"."tenant_id" = ?')
        ->not->toContain('team_id')
        ->and(CustomFieldDefinition::query()->getBindings())
        ->toBe(['tenant-1']);
});
