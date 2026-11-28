<?php

use ByJesper\LaravelCustomFields\Models\CustomFieldDefinition;
use ByJesper\LaravelCustomFields\Models\CustomFieldIndexValue;
use ByJesper\LaravelCustomFields\Services\ContextResolver;
use ByJesper\LaravelCustomFields\Services\CustomFieldSyncService;
use ByJesper\LaravelCustomFields\Support\Context;
use ByJesper\LaravelCustomFields\Tests\Fixtures\Contact;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;

beforeEach(function (): void {
    $this->resetSqliteDatabase();
    $this->createCustomFieldTables();
    $this->createEntityTables();
});

afterEach(function (): void {
    Date::useDefault();
});

it('syncs index rows when the application uses immutable dates', function (): void {
    Date::use(CarbonImmutable::class);

    createSyncDefinition('plan');

    $contact = Contact::query()->create(['id' => 'contact-a']);
    $contact->setCustomFieldValue('plan', 'gold');
    $contact->save();
    $contact->setCustomFieldValue('plan', 'silver');
    $contact->save();

    expect(activeSyncValues('contact-a'))->toBe(['plan' => 'silver'])
        ->and(CustomFieldIndexValue::query()->whereNotNull('valid_to')->pluck('value_string')->all())->toBe(['gold']);
});

it('syncs with the model context when the current context differs', function (): void {
    config()->set('custom-fields.tenancy.enabled', true);
    config()->set('custom-fields.teams.enabled', false);

    Model::clearBootedModels();

    app()->bind(ContextResolver::class, fn (): ContextResolver => new class implements ContextResolver
    {
        public function current(): Context
        {
            return new Context(tenantId: 'tenant-b');
        }

        public function forModel(Model $model): Context
        {
            return new Context(tenantId: $model->getAttribute('tenant_id'));
        }
    });

    $definition = createSyncDefinition('plan', ['tenant_id' => 'tenant-a']);
    createSyncDefinition('plan', ['tenant_id' => 'tenant-b']);

    CustomFieldIndexValue::withoutGlobalScopes()->create([
        'tenant_id' => 'tenant-a',
        'definition_id' => $definition->id,
        'entity_type' => 'contact',
        'entity_id' => 'contact-a',
        'value_string' => 'old',
        'valid_from' => now()->subMinute(),
        'valid_to' => null,
    ]);

    $contact = Contact::withoutEvents(fn (): Contact => Contact::query()->create([
        'id' => 'contact-a',
        'tenant_id' => 'tenant-a',
        'custom_field_values' => ['plan' => ['value' => 'new']],
    ]));

    app(CustomFieldSyncService::class)->syncToIndex($contact);

    $rows = CustomFieldIndexValue::withoutGlobalScopes()
        ->orderBy('value_string')
        ->get(['tenant_id', 'definition_id', 'value_string', 'valid_to']);

    expect($rows)->toHaveCount(2)
        ->and($rows[0]->value_string)->toBe('new')
        ->and($rows[0]->tenant_id)->toBe('tenant-a')
        ->and($rows[0]->definition_id)->toBe($definition->id)
        ->and($rows[0]->valid_to)->toBeNull()
        ->and($rows[1]->value_string)->toBe('old')
        ->and($rows[1]->valid_to)->not->toBeNull();
});

it('indexes the stored values when syncs run in a different order than the writes', function (): void {
    createSyncDefinition('plan');

    Contact::query()->create(['id' => 'contact-a']);

    $first = Contact::query()->findOrFail('contact-a');
    $second = Contact::query()->findOrFail('contact-a');

    Contact::withoutEvents(function () use ($first, $second): void {
        $first->setCustomFieldValue('plan', 'first');
        $first->save();
        $second->setCustomFieldValue('plan', 'second');
        $second->save();
    });

    $sync = app(CustomFieldSyncService::class);
    $sync->syncToIndex($second);
    $sync->syncToIndex($first);

    expect(activeSyncValues('contact-a'))->toBe(['plan' => 'second'])
        ->and(CustomFieldIndexValue::query()->count())->toBe(1);
});

it('only rewrites the index rows whose stored value differs', function (): void {
    createSyncDefinition('plan');
    createSyncDefinition('nickname');
    createSyncDefinition('region');

    $contact = Contact::query()->create(['id' => 'contact-a', 'custom_field_values' => [
        'plan' => ['value' => 'gold'],
        'nickname' => ['value' => null],
        'region' => ['value' => 'north'],
        'undefined' => ['value' => 'ignored'],
    ]]);

    $untouched = CustomFieldIndexValue::query()->whereIn('value_string', ['gold'])->orWhereNull('value_string')->pluck('id')->sort()->values()->all();

    $contact->update(['name' => 'Renamed']);
    app(CustomFieldSyncService::class)->syncToIndex($contact);

    expect(CustomFieldIndexValue::query()->count())->toBe(3)
        ->and(CustomFieldIndexValue::query()->whereNotNull('valid_to')->exists())->toBeFalse();

    $contact->update(['custom_field_values' => [
        'plan' => ['value' => 'gold'],
        'nickname' => ['value' => null],
        'undefined' => ['value' => 'ignored'],
    ]]);

    expect(activeSyncValues('contact-a'))->toBe(['nickname' => null, 'plan' => 'gold'])
        ->and(CustomFieldIndexValue::query()->whereNull('valid_to')->pluck('id')->sort()->values()->all())->toBe($untouched)
        ->and(CustomFieldIndexValue::query()->whereNotNull('valid_to')->pluck('value_string')->all())->toBe(['north']);

    $contact->setCustomFieldValue('nickname', 'Bee');
    $contact->save();

    expect(activeSyncValues('contact-a'))->toBe(['nickname' => 'Bee', 'plan' => 'gold'])
        ->and(CustomFieldIndexValue::query()->count())->toBe(4);
});

/**
 * @param  array<string, mixed>  $attributes
 */
function createSyncDefinition(string $fieldName, array $attributes = []): CustomFieldDefinition
{
    return CustomFieldDefinition::withoutGlobalScopes()->create(array_merge([
        'entity_type' => 'contact',
        'field_name' => $fieldName,
        'field_label' => ['en' => $fieldName],
        'field_type' => 'string',
    ], $attributes));
}

/**
 * @return array<string, string|null>
 */
function activeSyncValues(string $entityId): array
{
    return CustomFieldIndexValue::withoutGlobalScopes()
        ->with(['definition' => fn ($query) => $query->withoutGlobalScopes()])
        ->where('entity_id', $entityId)
        ->whereNull('valid_to')
        ->get()
        ->mapWithKeys(fn (CustomFieldIndexValue $row): array => [$row->definition->field_name => $row->value_string])
        ->sortKeys()
        ->all();
}
