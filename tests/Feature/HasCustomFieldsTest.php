<?php

use Illuminate\Validation\ValidationException;
use ByJesper\LaravelCustomFields\Models\CustomFieldDefinition;
use ByJesper\LaravelCustomFields\Tests\Fixtures\Contact;

beforeEach(function (): void {
    $this->resetSqliteDatabase();
    $this->createCustomFieldTables();
    $this->createEntityTables();
});

it('gets sets and resolves custom field values for a model', function (): void {
    $contact = new Contact(['id' => 'contact-1']);

    $contact->setCustomFieldValue('plan', 'gold');

    expect($contact->getCustomFieldValues())->toBe(['plan' => ['value' => 'gold']])
        ->and($contact->getCustomFieldValue('plan'))->toBe('gold')
        ->and($contact->getCustomFieldEntityType())->toBe('contact');
});

it('loads active definitions in group and sort order', function (): void {
    CustomFieldDefinition::query()->create([
        'id' => '018f11f2-7ad2-72f1-9ea1-1867d37a0001',
        'entity_type' => 'contact',
        'field_name' => 'third',
        'field_label' => ['en' => 'Third'],
        'field_type' => 'string',
        'group_level_1' => 'B',
        'group_level_2' => 'General',
        'sort_order' => 10,
        'is_active' => true,
    ]);
    CustomFieldDefinition::query()->create([
        'id' => '018f11f2-7ad2-72f1-9ea1-1867d37a0002',
        'entity_type' => 'contact',
        'field_name' => 'first',
        'field_label' => ['en' => 'First'],
        'field_type' => 'string',
        'group_level_1' => 'A',
        'group_level_2' => 'General',
        'sort_order' => 20,
        'is_active' => true,
    ]);
    CustomFieldDefinition::query()->create([
        'id' => '018f11f2-7ad2-72f1-9ea1-1867d37a0003',
        'entity_type' => 'contact',
        'field_name' => 'second',
        'field_label' => ['en' => 'Second'],
        'field_type' => 'string',
        'group_level_1' => 'A',
        'group_level_2' => 'General',
        'sort_order' => 30,
        'is_active' => true,
    ]);

    $fields = array_map(
        fn (CustomFieldDefinition $definition): string => $definition->field_name,
        (new Contact)->getCustomFieldDefinitions(),
    );

    expect($fields)->toBe(['first', 'second', 'third']);
});

it('maps validation failures onto custom field keys', function (): void {
    CustomFieldDefinition::query()->create([
        'id' => '018f11f2-7ad2-72f1-9ea1-1867d37a0004',
        'entity_type' => 'contact',
        'field_name' => 'plan',
        'field_label' => ['en' => 'Plan'],
        'field_type' => 'string',
        'validation_rules' => ['required' => true],
        'is_active' => true,
    ]);

    expect(fn () => (new Contact)->validateCustomFields([]))
        ->toThrow(ValidationException::class, 'The field is required.');
});
