<?php

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use ByJesper\LaravelCustomFields\Models\CustomFieldDefinition;
use ByJesper\LaravelCustomFields\Models\CustomFieldIndexValue;
use ByJesper\LaravelCustomFields\Tests\Fixtures\Contact;

beforeEach(function (): void {
    $this->resetSqliteDatabase();
    $this->createCustomFieldTables();
    $this->createEntityTables();

    Gate::before(fn (?object $user = null): bool => true);
});

it('creates definitions through the optional api and validates temporal rules', function (): void {
    $this->postJson('/api/custom-fields/definitions', [
        'entity_type' => 'contact',
        'field_name' => 'starts_on',
        'field_label' => ['en' => 'Starts on'],
        'field_type' => 'date',
        'validation_rules' => [
            'min' => ['type' => 'relative', 'anchor' => 'today', 'offset' => 0, 'unit' => 'days'],
        ],
    ])->assertSuccessful()
        ->assertJsonPath('data.field_name', 'starts_on');

    $this->postJson('/api/custom-fields/definitions', [
        'entity_type' => 'contact',
        'field_name' => 'broken_date',
        'field_label' => ['en' => 'Broken date'],
        'field_type' => 'date',
        'validation_rules' => [
            'min' => ['type' => 'relative', 'anchor' => 'now', 'offset' => 0, 'unit' => 'days'],
        ],
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('validation_rules');
});

it('updates model custom field values through the optional api', function (): void {
    CustomFieldDefinition::query()->create([
        'id' => '018f11f2-7ad2-72f1-9ea1-1867d37a1001',
        'entity_type' => 'contact',
        'field_name' => 'plan',
        'field_label' => ['en' => 'Plan'],
        'field_type' => 'string',
        'validation_rules' => ['required' => true],
        'is_active' => true,
    ]);
    Contact::query()->create(['id' => 'contact-a', 'name' => 'A']);

    $this->putJson('/api/custom-fields/entities/contact/contact-a/values', [
        'custom_fields' => ['plan' => 'gold'],
    ])->assertSuccessful()
        ->assertJsonPath('message', 'Custom fields updated.');

    expect(Contact::query()->find('contact-a')->getCustomFieldValue('plan'))->toBe('gold')
        ->and(CustomFieldIndexValue::query()->where('entity_id', 'contact-a')->where('value_string', 'gold')->exists())
        ->toBeTrue();
});

it('writes isolated context migration files for tenancy and teams setup commands', function (): void {
    $databasePath = sys_get_temp_dir().'/custom-fields-test-'.bin2hex(random_bytes(4));
    mkdir($databasePath.'/migrations', 0777, true);
    app()->useDatabasePath($databasePath);

    $this->artisan('custom-fields:setup-tenancy')->assertSuccessful();
    $this->artisan('custom-fields:setup-teams')->assertSuccessful();

    $files = collect(glob($databasePath.'/migrations/*.php') ?: [])->map(fn (string $path): string => basename($path));

    expect($files->contains(fn (string $file): bool => str_contains($file, 'add_tenant_id_to_custom_fields_tables')))->toBeTrue()
        ->and($files->contains(fn (string $file): bool => str_contains($file, 'add_team_id_to_custom_fields_tables')))->toBeTrue();
});

it('rebuilds index rows from entity json values', function (): void {
    CustomFieldDefinition::query()->create([
        'id' => '018f11f2-7ad2-72f1-9ea1-1867d37a1002',
        'entity_type' => 'contact',
        'field_name' => 'plan',
        'field_label' => ['en' => 'Plan'],
        'field_type' => 'string',
        'is_active' => true,
    ]);
    Contact::query()->create([
        'id' => 'contact-a',
        'name' => 'A',
        'custom_field_values' => ['plan' => ['value' => 'gold']],
    ]);

    $this->artisan('custom-fields:rebuild-index')->assertSuccessful();

    expect(Schema::hasTable('custom_field_index_values'))->toBeTrue()
        ->and(CustomFieldIndexValue::query()->where('entity_id', 'contact-a')->where('value_string', 'gold')->exists())
        ->toBeTrue();
});
