<?php

use ByJesper\LaravelCustomFields\Models\CustomFieldDefinition;
use ByJesper\LaravelCustomFields\Models\CustomFieldIndexValue;
use ByJesper\LaravelCustomFields\Services\CustomFieldQueryBuilder;
use ByJesper\LaravelCustomFields\Tests\Fixtures\Contact;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function (): void {
    if (! $this->usePostgresIntegrationDatabase()) {
        $this->markTestSkipped('PostgreSQL integration database is not configured.');
    }

    DB::statement('DROP TABLE IF EXISTS custom_field_index_values CASCADE');
    DB::statement('DROP TABLE IF EXISTS custom_field_definitions CASCADE');
    DB::statement('DROP TABLE IF EXISTS cf_test_contacts CASCADE');
    DB::statement('DROP TABLE IF EXISTS cf_test_organizations CASCADE');
});

it('runs package migrations with every context shape', function (array $tenancy, array $teams, array $expectedColumns): void {
    config()->set('custom-fields.tenancy', array_merge(config('custom-fields.tenancy'), $tenancy));
    config()->set('custom-fields.teams', array_merge(config('custom-fields.teams'), $teams));

    runPackageMigrationsForIntegration();

    foreach ($expectedColumns as $column) {
        expect(Schema::hasColumn('custom_field_definitions', $column))->toBeTrue()
            ->and(Schema::hasColumn('custom_field_index_values', $column))->toBeTrue();
    }

    expect(Schema::hasTable('custom_field_definitions'))->toBeTrue()
        ->and(Schema::hasTable('custom_field_index_values'))->toBeTrue();
})->with([
    'no context' => [['enabled' => false], ['enabled' => false], []],
    'tenant only' => [['enabled' => true, 'column' => 'tenant_id'], ['enabled' => false], ['tenant_id']],
    'team only' => [['enabled' => false], ['enabled' => true, 'column' => 'team_id'], ['team_id']],
    'tenant and team' => [['enabled' => true, 'column' => 'tenant_id'], ['enabled' => true, 'column' => 'team_id'], ['tenant_id', 'team_id']],
])->group('integration');

it('generates uuid version 7 identifiers for package models', function (): void {
    runPackageMigrationsForIntegration();

    $definition = CustomFieldDefinition::query()->create([
        'entity_type' => 'contact',
        'field_name' => 'plan',
        'field_label' => ['en' => 'Plan'],
        'field_type' => 'string',
    ]);

    expect($definition->id)->toMatch('/^[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/');
})->group('integration');

it('queries json containment and range operators on PostgreSQL jsonb indexes', function (): void {
    runPackageMigrationsForIntegration();
    $this->createEntityTables();

    Contact::query()->create(['id' => '018f11f2-7ad2-72f1-9ea1-1867d37a2001', 'name' => 'A']);
    Contact::query()->create(['id' => '018f11f2-7ad2-72f1-9ea1-1867d37a2002', 'name' => 'B']);

    $tags = CustomFieldDefinition::query()->create([
        'entity_type' => 'contact',
        'field_name' => 'tags',
        'field_label' => ['en' => 'Tags'],
        'field_type' => 'multi_select',
        'config' => ['options' => [['value' => 'vip', 'label' => ['en' => 'VIP']]]],
    ]);
    $availability = CustomFieldDefinition::query()->create([
        'entity_type' => 'contact',
        'field_name' => 'availability',
        'field_label' => ['en' => 'Availability'],
        'field_type' => 'time_range',
        'config' => ['allow_overnight' => true],
    ]);

    CustomFieldIndexValue::query()->create([
        'definition_id' => $tags->id,
        'entity_type' => 'contact',
        'entity_id' => '018f11f2-7ad2-72f1-9ea1-1867d37a2001',
        'value_json' => ['vip', 'beta'],
        'valid_from' => now(),
    ]);
    CustomFieldIndexValue::query()->create([
        'definition_id' => $availability->id,
        'entity_type' => 'contact',
        'entity_id' => '018f11f2-7ad2-72f1-9ea1-1867d37a2001',
        'value_json' => ['start' => '22:00:00', 'end' => '06:00:00'],
        'valid_from' => now(),
    ]);

    $builder = app(CustomFieldQueryBuilder::class);

    expect($builder->applyFilter(Contact::query(), 'contact', 'tags', 'contains', ['vip'])->pluck('id')->all())
        ->toBe(['018f11f2-7ad2-72f1-9ea1-1867d37a2001'])
        ->and($builder->applyFilter(Contact::query(), 'contact', 'availability', 'range_contains', '23:30')->pluck('id')->all())
        ->toBe(['018f11f2-7ad2-72f1-9ea1-1867d37a2001'])
        ->and($builder->applyFilter(Contact::query(), 'contact', 'availability', 'range_overlaps', ['start' => '05:00', 'end' => '07:00'])->pluck('id')->all())
        ->toBe(['018f11f2-7ad2-72f1-9ea1-1867d37a2001']);
})->group('integration');

function runPackageMigrationsForIntegration(): void
{
    (include __DIR__.'/../../database/migrations/0001_01_01_000001_create_custom_field_definitions_table.php')->up();
    (include __DIR__.'/../../database/migrations/0001_01_01_000002_create_custom_field_index_values_table.php')->up();
}
