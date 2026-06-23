<?php

use Illuminate\Validation\ValidationException;
use ByJesper\LaravelCustomFields\Models\CustomFieldDefinition;
use ByJesper\LaravelCustomFields\Services\CustomFieldTypeRegistry;

it('registers built in field types and aliases enum to select', function (): void {
    $registry = app(CustomFieldTypeRegistry::class);

    expect($registry->has('string'))->toBeTrue()
        ->and($registry->has('date_range'))->toBeTrue()
        ->and($registry->has('enum'))->toBeTrue()
        ->and($registry->normalize('enum'))->toBe('select')
        ->and($registry->get('enum')->getName())->toBe('select');
});

it('reports index columns for scalar relationship and json backed field types', function (): void {
    $registry = app(CustomFieldTypeRegistry::class);

    expect($registry->getIndexColumn('string'))->toBe('value_string')
        ->and($registry->getIndexColumn('integer'))->toBe('value_integer')
        ->and($registry->getIndexColumn('boolean'))->toBe('value_boolean')
        ->and($registry->getIndexColumn('relationship'))->toBe('value_uuid')
        ->and($registry->getIndexColumn('multi_select'))->toBe('value_json');
});

it('casts and validates representative built in field values', function (): void {
    $registry = app(CustomFieldTypeRegistry::class);
    $integer = new CustomFieldDefinition(['field_name' => 'headcount', 'field_type' => 'integer']);
    $select = new CustomFieldDefinition([
        'field_name' => 'segment',
        'field_type' => 'select',
        'config' => ['options' => [['value' => 'vip', 'label' => ['en' => 'VIP']]]],
    ]);
    $required = new CustomFieldDefinition([
        'field_name' => 'name',
        'field_type' => 'string',
        'validation_rules' => ['required' => true],
    ]);

    expect($registry->get('integer')->cast('42', $integer))->toBe(42)
        ->and($registry->get('select')->cast('vip', $select))->toBe('vip');

    expect(fn () => $registry->get('select')->validate('missing', $select))
        ->toThrow(InvalidArgumentException::class)
        ->and(fn () => $registry->get('string')->validate(null, $required))
        ->toThrow(ValidationException::class);
});
