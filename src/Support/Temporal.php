<?php

namespace ByJesper\LaravelCustomFields\Support;

use ByJesper\LaravelCustomFields\Models\CustomFieldDefinition;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use InvalidArgumentException;

class Temporal
{
    public static function normalizeDate(mixed $value): string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            throw new InvalidArgumentException('Value must be a valid date (YYYY-MM-DD).');
        }

        try {
            $date = CarbonImmutable::createFromFormat('!Y-m-d', $value);
        } catch (\Throwable) {
            throw new InvalidArgumentException('Value must be a valid date (YYYY-MM-DD).');
        }

        if (! $date instanceof CarbonImmutable || $date->format('Y-m-d') !== $value) {
            throw new InvalidArgumentException('Value must be a valid date (YYYY-MM-DD).');
        }

        return $value;
    }

    public static function normalizeDateTime(mixed $value): string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }

        if (! is_string($value) || trim($value) === '') {
            throw new InvalidArgumentException('Value must be a valid datetime.');
        }

        try {
            return CarbonImmutable::parse($value, config('app.timezone'))->format('Y-m-d H:i:s');
        } catch (\Throwable) {
            throw new InvalidArgumentException('Value must be a valid datetime.');
        }
    }

    public static function normalizeTime(mixed $value): string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('H:i:s');
        }

        if (! is_string($value) || ! preg_match('/^(\d{2}):(\d{2})(?::(\d{2}))?$/', $value, $matches)) {
            throw new InvalidArgumentException('Value must be a valid time (HH:MM or HH:MM:SS).');
        }

        $hours = (int) $matches[1];
        $minutes = (int) $matches[2];
        $seconds = isset($matches[3]) ? (int) $matches[3] : 0;

        if ($hours > 23 || $minutes > 59 || $seconds > 59) {
            throw new InvalidArgumentException('Value must be a valid time (HH:MM or HH:MM:SS).');
        }

        return sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds);
    }

    public static function validateDate(mixed $value, CustomFieldDefinition $definition): string
    {
        $normalized = self::normalizeDate($value);
        self::validateBounds($normalized, $definition, 'date');

        return $normalized;
    }

    public static function validateDateTime(mixed $value, CustomFieldDefinition $definition): string
    {
        $normalized = self::normalizeDateTime($value);
        self::validateBounds($normalized, $definition, 'datetime');

        return $normalized;
    }

    public static function validateTime(mixed $value, CustomFieldDefinition $definition): string
    {
        $normalized = self::normalizeTime($value);
        self::validateBounds($normalized, $definition, 'time');
        self::validateStep($normalized, $definition);

        return $normalized;
    }

    /** @return array{start: string, end: string} */
    public static function normalizeRange(mixed $value, CustomFieldDefinition $definition, string $type): array
    {
        if (! is_array($value)) {
            throw new InvalidArgumentException('Range value must be an array with start and end values.');
        }

        $start = $value['start'] ?? null;
        $end = $value['end'] ?? null;

        if ($start === null || $start === '' || $end === null || $end === '') {
            throw new InvalidArgumentException('Range value must include start and end values.');
        }

        [$start, $end] = match ($type) {
            'date_range' => [self::validateDate($start, $definition), self::validateDate($end, $definition)],
            'datetime_range' => [self::validateDateTime($start, $definition), self::validateDateTime($end, $definition)],
            'time_range' => [self::validateTime($start, $definition), self::validateTime($end, $definition)],
            default => throw new InvalidArgumentException("Unsupported temporal range type [{$type}]."),
        };

        if ($start > $end && ($type !== 'time_range' || ! $definition->getConfigValue('allow_overnight', false))) {
            throw new InvalidArgumentException('Range start must be before or equal to range end.');
        }

        return ['start' => $start, 'end' => $end];
    }

    /**
     * @param  array<string, mixed>|null  $validationRules
     * @param  array<string, mixed>|null  $config
     */
    public static function validateDefinitionRules(string $fieldType, ?array $validationRules, ?array $config = null): void
    {
        if (! in_array($fieldType, ['date', 'datetime', 'time', 'date_range', 'datetime_range', 'time_range'], true)) {
            return;
        }

        $definition = new CustomFieldDefinition([
            'field_name' => 'definition',
            'field_type' => $fieldType,
            'validation_rules' => $validationRules ?? [],
            'config' => $config ?? [],
        ]);

        foreach (['min', 'max'] as $bound) {
            if (array_key_exists($bound, $validationRules ?? [])) {
                self::resolveBound($validationRules[$bound], $fieldType, $bound);
            }
        }

        if (in_array($fieldType, ['time', 'time_range'], true)) {
            self::normalizeStep($definition->getConfigValue('step_minutes'));
        }
    }

    private static function validateBounds(string $value, CustomFieldDefinition $definition, string $type): void
    {
        $min = $definition->getValidationRule('min');
        $max = $definition->getValidationRule('max');

        if ($min !== null && $value < self::resolveBound($min, $type, 'min')) {
            throw new InvalidArgumentException('Value is before the allowed minimum.');
        }

        if ($max !== null && $value > self::resolveBound($max, $type, 'max')) {
            throw new InvalidArgumentException('Value is after the allowed maximum.');
        }
    }

    private static function validateStep(string $value, CustomFieldDefinition $definition): void
    {
        $step = $definition->getConfigValue('step_minutes');

        if ($step === null) {
            return;
        }

        $step = self::normalizeStep($step);

        [$hours, $minutes, $seconds] = array_map(intval(...), explode(':', $value));
        $totalSeconds = ($hours * 3600) + ($minutes * 60) + $seconds;

        if ($totalSeconds % ($step * 60) !== 0) {
            throw new InvalidArgumentException("Value must align to {$step} minute increments.");
        }
    }

    private static function normalizeStep(mixed $step): ?int
    {
        if ($step === null || $step === '') {
            return null;
        }

        if (is_string($step) && ctype_digit($step)) {
            $step = (int) $step;
        }

        if (! is_int($step) || $step < 1 || $step > 1440) {
            throw new InvalidArgumentException('Time step must be an integer between 1 and 1440 minutes.');
        }

        return $step;
    }

    private static function resolveBound(mixed $rule, string $type, string $bound): string
    {
        if (is_string($rule)) {
            return self::normalizeFixedBound($rule, $type);
        }

        if (! is_array($rule)) {
            throw new InvalidArgumentException("The {$bound} temporal constraint must be an array.");
        }

        return match ($rule['type'] ?? null) {
            'fixed' => self::normalizeFixedBound($rule['value'] ?? null, $type),
            'relative' => self::normalizeRelativeBound($rule, $type),
            default => throw new InvalidArgumentException("The {$bound} temporal constraint type must be fixed or relative."),
        };
    }

    private static function normalizeFixedBound(mixed $value, string $type): string
    {
        return match ($type) {
            'date', 'date_range' => self::normalizeDate($value),
            'datetime', 'datetime_range' => self::normalizeDateTime($value),
            'time', 'time_range' => self::normalizeTime($value),
            default => throw new InvalidArgumentException("Unsupported temporal type [{$type}]."),
        };
    }

    /** @param array<string, mixed> $rule */
    private static function normalizeRelativeBound(array $rule, string $type): string
    {
        if (in_array($type, ['time', 'time_range'], true)) {
            throw new InvalidArgumentException('Time constraints do not support relative bounds.');
        }

        $anchor = $rule['anchor'] ?? null;
        $offset = $rule['offset'] ?? null;
        $unit = $rule['unit'] ?? null;

        if (! is_int($offset)) {
            throw new InvalidArgumentException('Relative temporal constraints require an integer offset.');
        }

        $dateTypes = ['date', 'date_range'];
        $allowedAnchor = in_array($type, $dateTypes, true) ? 'today' : 'now';

        if ($anchor !== $allowedAnchor) {
            throw new InvalidArgumentException("Relative {$type} constraints must use the {$allowedAnchor} anchor.");
        }

        $base = in_array($type, $dateTypes, true)
            ? CarbonImmutable::today(config('app.timezone'))
            : CarbonImmutable::now(config('app.timezone'));

        $resolved = match ($unit) {
            'minutes' => $base->addMinutes($offset),
            'hours' => $base->addHours($offset),
            'days' => $base->addDays($offset),
            'weeks' => $base->addWeeks($offset),
            'months' => $base->addMonths($offset),
            'years' => $base->addYears($offset),
            default => throw new InvalidArgumentException('Unsupported relative temporal constraint unit.'),
        };

        return in_array($type, $dateTypes, true)
            ? $resolved->format('Y-m-d')
            : $resolved->format('Y-m-d H:i:s');
    }
}
