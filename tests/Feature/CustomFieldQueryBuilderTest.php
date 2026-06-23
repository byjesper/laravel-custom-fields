<?php

use ByJesper\LaravelCustomFields\Models\CustomFieldDefinition;
use ByJesper\LaravelCustomFields\Models\CustomFieldIndexValue;
use ByJesper\LaravelCustomFields\Services\CustomFieldQueryBuilder;
use ByJesper\LaravelCustomFields\Tests\Fixtures\Contact;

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

it('accepts keyed shorthand filters alongside explicit filters', function (): void {
    $plan = createDefinitionForQuery('plan', 'string');
    $score = createDefinitionForQuery('score', 'integer');
    $active = createDefinitionForQuery('active', 'boolean');

    createIndexValueForQuery($plan->id, 'contact-a', ['value_string' => 'gold']);
    createIndexValueForQuery($plan->id, 'contact-b', ['value_string' => 'gold']);
    createIndexValueForQuery($score->id, 'contact-a', ['value_integer' => 90]);
    createIndexValueForQuery($score->id, 'contact-b', ['value_integer' => 40]);
    createIndexValueForQuery($active->id, 'contact-a', ['value_boolean' => true]);
    createIndexValueForQuery($active->id, 'contact-b', ['value_boolean' => false]);

    $builder = app(CustomFieldQueryBuilder::class);

    expect($builder->applyFilters(Contact::query(), 'contact', [
        'plan' => 'gold',
        'score' => ['>', 50],
        'active' => true,
    ])->pluck('id')->all())->toBe(['contact-a'])
        ->and($builder->applyFilters(Contact::query(), 'contact', [
            'plan' => 'gold',
            ['field' => 'score', 'operator' => 'in', 'value' => [40, 90]],
        ])->pluck('id')->sort()->values()->all())->toBe(['contact-a', 'contact-b']);
});

it('filters through HasCustomFields query scopes', function (): void {
    $plan = createDefinitionForQuery('plan', 'string');
    $score = createDefinitionForQuery('score', 'integer');

    createIndexValueForQuery($plan->id, 'contact-a', ['value_string' => 'gold']);
    createIndexValueForQuery($plan->id, 'contact-b', ['value_string' => 'silver']);
    createIndexValueForQuery($score->id, 'contact-a', ['value_integer' => 90]);
    createIndexValueForQuery($score->id, 'contact-b', ['value_integer' => 40]);

    expect(Contact::query()->whereCustomField('plan', 'gold')->pluck('id')->all())
        ->toBe(['contact-a'])
        ->and(Contact::query()->whereCustomField('score', '>=', 50)->pluck('id')->all())
        ->toBe(['contact-a'])
        ->and(Contact::query()->whereCustomFields([
            'plan' => 'gold',
            'score' => ['>', 50],
        ])->pluck('id')->all())
        ->toBe(['contact-a']);
});

it('supports OR custom field scopes', function (): void {
    $plan = createDefinitionForQuery('plan', 'string');

    createIndexValueForQuery($plan->id, 'contact-a', ['value_string' => 'gold']);
    createIndexValueForQuery($plan->id, 'contact-b', ['value_string' => 'silver']);

    expect(Contact::query()
        ->where('name', 'B')
        ->orWhereCustomField('plan', 'gold')
        ->pluck('id')
        ->sort()
        ->values()
        ->all())->toBe(['contact-a', 'contact-b']);
});

it('ORs plural custom field scope groups while ANDing filters inside the group', function (): void {
    $plan = createDefinitionForQuery('plan', 'string');
    $score = createDefinitionForQuery('score', 'integer');

    Contact::query()->create(['id' => 'contact-c', 'name' => 'C']);

    createIndexValueForQuery($plan->id, 'contact-a', ['value_string' => 'gold']);
    createIndexValueForQuery($plan->id, 'contact-b', ['value_string' => 'silver']);
    createIndexValueForQuery($plan->id, 'contact-c', ['value_string' => 'silver']);
    createIndexValueForQuery($score->id, 'contact-a', ['value_integer' => 90]);
    createIndexValueForQuery($score->id, 'contact-b', ['value_integer' => 40]);
    createIndexValueForQuery($score->id, 'contact-c', ['value_integer' => 90]);

    expect(Contact::query()
        ->where('name', 'B')
        ->orWhereCustomFields([
            'plan' => 'gold',
            'score' => ['>', 50],
        ])
        ->pluck('id')
        ->sort()
        ->values()
        ->all())->toBe(['contact-a', 'contact-b']);
});

it('requires explicit null operators and applies them to current index rows', function (): void {
    $nickname = createDefinitionForQuery('nickname', 'string');

    createIndexValueForQuery($nickname->id, 'contact-a', ['value_string' => null]);
    createIndexValueForQuery($nickname->id, 'contact-b', ['value_string' => 'Bee']);

    $builder = app(CustomFieldQueryBuilder::class);

    expect($builder->applyFilters(Contact::query(), 'contact', [
        'nickname' => ['is_null'],
    ])->pluck('id')->all())->toBe(['contact-a'])
        ->and(Contact::query()->whereCustomField('nickname', 'is_not_null')->pluck('id')->all())
        ->toBe(['contact-b']);

    $builder->applyFilters(Contact::query(), 'contact', [
        'nickname' => null,
    ]);
})->throws(InvalidArgumentException::class, 'cannot use bare null');

it('rejects explicit null comparisons without a null operator', function (): void {
    createDefinitionForQuery('nickname', 'string');

    Contact::query()->whereCustomField('nickname', '=', null)->pluck('id')->all();
})->throws(InvalidArgumentException::class, 'cannot compare null');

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
