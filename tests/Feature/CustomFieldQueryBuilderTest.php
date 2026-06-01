<?php

use Yezper\LaravelCustomFields\Models\CustomFieldDefinition;
use Yezper\LaravelCustomFields\Models\CustomFieldIndexValue;
use Yezper\LaravelCustomFields\Services\CustomFieldQueryBuilder;
use Yezper\LaravelCustomFields\Tests\Fixtures\Contact;

beforeEach(function (): void {
    $this->resetSqliteDatabase();
    $this->createCustomFieldTables();
    $this->createEntityTables();

    Contact::query()->create(['id' => 'contact-a', 'name' => 'A']);
    Contact::query()->create(['id' => 'contact-b', 'name' => 'B']);
});

it('filters indexed scalar custom fields with common operators', function (): void {
    $plan = createDefinitionForQuery('plan', 'string');
    $score = createDefinitionForQuery('score', 'integer');
    $active = createDefinitionForQuery('active', 'boolean');

    createIndexValueForQuery($plan->id, 'contact-a', ['value_string' => 'gold']);
    createIndexValueForQuery($plan->id, 'contact-b', ['value_string' => 'silver']);
    createIndexValueForQuery($score->id, 'contact-a', ['value_integer' => 90]);
    createIndexValueForQuery($score->id, 'contact-b', ['value_integer' => 40]);
    createIndexValueForQuery($active->id, 'contact-a', ['value_boolean' => true]);
    createIndexValueForQuery($active->id, 'contact-b', ['value_boolean' => false]);

    $builder = app(CustomFieldQueryBuilder::class);

    expect($builder->applyFilter(Contact::query(), 'contact', 'plan', '=', 'gold')->pluck('id')->all())
        ->toBe(['contact-a'])
        ->and($builder->applyFilter(Contact::query(), 'contact', 'plan', 'like', 'sil')->pluck('id')->all())
        ->toBe(['contact-b'])
        ->and($builder->applyFilter(Contact::query(), 'contact', 'score', '>=', 50)->pluck('id')->all())
        ->toBe(['contact-a'])
        ->and($builder->applyFilter(Contact::query(), 'contact', 'score', 'in', [40, 90])->pluck('id')->sort()->values()->all())
        ->toBe(['contact-a', 'contact-b'])
        ->and($builder->applyFilter(Contact::query(), 'contact', 'active', '=', true)->pluck('id')->all())
        ->toBe(['contact-a']);
});

it('applies multiple normalized filters together', function (): void {
    $plan = createDefinitionForQuery('plan', 'string');
    $score = createDefinitionForQuery('score', 'integer');

    createIndexValueForQuery($plan->id, 'contact-a', ['value_string' => 'gold']);
    createIndexValueForQuery($plan->id, 'contact-b', ['value_string' => 'gold']);
    createIndexValueForQuery($score->id, 'contact-a', ['value_integer' => 90]);
    createIndexValueForQuery($score->id, 'contact-b', ['value_integer' => 40]);

    $results = app(CustomFieldQueryBuilder::class)->applyFilters(Contact::query(), 'contact', [
        ['field' => 'plan', 'operator' => '=', 'value' => 'gold'],
        ['field' => 'score', 'operator' => '>', 'value' => 50],
    ])->pluck('id')->all();

    expect($results)->toBe(['contact-a']);
});

function createDefinitionForQuery(string $fieldName, string $fieldType, array $config = []): CustomFieldDefinition
{
    return CustomFieldDefinition::query()->create([
        'id' => fake()->uuid(),
        'entity_type' => 'contact',
        'field_name' => $fieldName,
        'field_label' => ['en' => str($fieldName)->headline()->toString()],
        'field_type' => $fieldType,
        'config' => $config,
        'validation_rules' => [],
        'is_active' => true,
    ]);
}

function createIndexValueForQuery(string $definitionId, string $entityId, array $values): CustomFieldIndexValue
{
    return CustomFieldIndexValue::query()->create(array_merge([
        'id' => fake()->uuid(),
        'definition_id' => $definitionId,
        'entity_type' => 'contact',
        'entity_id' => $entityId,
        'valid_from' => now(),
        'valid_to' => null,
    ], $values));
}
