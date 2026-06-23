<?php

use ByJesper\LaravelCustomFields\Models\CustomFieldDefinition;
use ByJesper\LaravelCustomFields\Support\Temporal;
use ByJesper\LaravelCustomFields\Types\DateRangeType;
use ByJesper\LaravelCustomFields\Types\DateTimeType;
use ByJesper\LaravelCustomFields\Types\DateType;
use ByJesper\LaravelCustomFields\Types\TimeRangeType;
use ByJesper\LaravelCustomFields\Types\TimeType;
use Carbon\CarbonImmutable;

afterEach(function (): void {
    CarbonImmutable::setTestNow();
});

it('validates date fixed and relative bounds', function (): void {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-05-28 12:00:00', 'UTC'));

    $definition = new CustomFieldDefinition([
        'field_name' => 'starts_on',
        'field_type' => 'date',
        'validation_rules' => [
            'min' => ['type' => 'relative', 'anchor' => 'today', 'offset' => -7, 'unit' => 'days'],
            'max' => ['type' => 'fixed', 'value' => '2026-06-30'],
        ],
    ]);

    (new DateType)->validate('2026-05-28', $definition);

    expect(fn () => (new DateType)->validate('2026-05-01', $definition))
        ->toThrow(InvalidArgumentException::class);
});

it('validates datetime relative bounds', function (): void {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-05-28 12:00:00', 'UTC'));

    $definition = new CustomFieldDefinition([
        'field_name' => 'completed_at',
        'field_type' => 'datetime',
        'validation_rules' => [
            'min' => ['type' => 'relative', 'anchor' => 'now', 'offset' => -2, 'unit' => 'hours'],
            'max' => ['type' => 'relative', 'anchor' => 'now', 'offset' => 30, 'unit' => 'minutes'],
        ],
    ]);

    (new DateTimeType)->validate('2026-05-28 11:00:00', $definition);

    expect(fn () => (new DateTimeType)->validate('2026-05-28 09:00:00', $definition))
        ->toThrow(InvalidArgumentException::class);
});

it('validates time bounds and step minutes', function (): void {
    $definition = new CustomFieldDefinition([
        'field_name' => 'starts_at',
        'field_type' => 'time',
        'config' => ['step_minutes' => 15],
        'validation_rules' => [
            'min' => ['type' => 'fixed', 'value' => '08:00'],
            'max' => ['type' => 'fixed', 'value' => '10:00'],
        ],
    ]);

    (new TimeType)->validate('08:30', $definition);

    expect(fn () => (new TimeType)->validate('08:10', $definition))
        ->toThrow(InvalidArgumentException::class);
});

it('casts date range values into the canonical json shape', function (): void {
    $definition = new CustomFieldDefinition([
        'field_name' => 'valid_between',
        'field_type' => 'date_range',
        'validation_rules' => [],
    ]);

    expect((new DateRangeType)->cast(['start' => '2026-06-01', 'end' => '2026-06-30'], $definition))
        ->toBe(['start' => '2026-06-01', 'end' => '2026-06-30']);
});

it('applies temporal bounds to both range endpoints', function (): void {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-05-28 12:00:00', 'UTC'));

    $definition = new CustomFieldDefinition([
        'field_name' => 'booking_window',
        'field_type' => 'date_range',
        'validation_rules' => [
            'min' => ['type' => 'relative', 'anchor' => 'today', 'offset' => 0, 'unit' => 'days'],
            'max' => ['type' => 'relative', 'anchor' => 'today', 'offset' => 7, 'unit' => 'days'],
        ],
    ]);

    (new DateRangeType)->validate(['start' => '2026-05-28', 'end' => '2026-06-04'], $definition);

    expect(fn () => (new DateRangeType)->validate(['start' => '2026-05-28', 'end' => '2026-06-05'], $definition))
        ->toThrow(InvalidArgumentException::class);
});

it('supports explicitly allowed overnight time ranges', function (): void {
    $definition = new CustomFieldDefinition([
        'field_name' => 'availability',
        'field_type' => 'time_range',
        'config' => ['allow_overnight' => true],
        'validation_rules' => [],
    ]);

    expect((new TimeRangeType)->cast(['start' => '22:00', 'end' => '06:00'], $definition))
        ->toBe(['start' => '22:00:00', 'end' => '06:00:00']);
});

it('rejects overnight time ranges by default', function (): void {
    $definition = new CustomFieldDefinition([
        'field_name' => 'availability',
        'field_type' => 'time_range',
        'validation_rules' => [],
    ]);

    expect(fn () => (new TimeRangeType)->cast(['start' => '22:00', 'end' => '06:00'], $definition))
        ->toThrow(InvalidArgumentException::class);
});

it('accepts negative relative offsets for temporal definition rules', function (): void {
    Temporal::validateDefinitionRules('date', [
        'min' => ['type' => 'relative', 'anchor' => 'today', 'offset' => -1, 'unit' => 'days'],
    ]);

    Temporal::validateDefinitionRules('datetime', [
        'min' => ['type' => 'relative', 'anchor' => 'now', 'offset' => -2, 'unit' => 'hours'],
    ]);

    expect(true)->toBeTrue();
});

it('rejects relative date bounds with invalid anchors', function (): void {
    expect(fn () => Temporal::validateDefinitionRules('date', [
        'min' => ['type' => 'relative', 'anchor' => 'now', 'offset' => 1, 'unit' => 'days'],
    ]))->toThrow(InvalidArgumentException::class);
});

it('rejects relative temporal bounds with non-integer offsets', function (): void {
    expect(fn () => Temporal::validateDefinitionRules('date', [
        'min' => ['type' => 'relative', 'anchor' => 'today', 'offset' => 1.5, 'unit' => 'days'],
    ]))->toThrow(InvalidArgumentException::class);
});

it('rejects relative bounds on time fields', function (): void {
    expect(fn () => Temporal::validateDefinitionRules('time', [
        'min' => ['type' => 'relative', 'anchor' => 'now', 'offset' => 1, 'unit' => 'hours'],
    ]))->toThrow(InvalidArgumentException::class);
});
