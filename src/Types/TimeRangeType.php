<?php

namespace ByJesper\LaravelCustomFields\Types;

use ByJesper\LaravelCustomFields\Contracts\CustomFieldTypeHandler;
use ByJesper\LaravelCustomFields\Models\CustomFieldDefinition;
use ByJesper\LaravelCustomFields\Support\Temporal;
use Illuminate\Validation\ValidationException;

class TimeRangeType implements CustomFieldTypeHandler
{
    public function getName(): string
    {
        return 'time_range';
    }

    public function getLabel(): string
    {
        return 'Time range';
    }

    public function getDefaultConfig(): array
    {
        return ['allow_overnight' => false];
    }

    public function validate(mixed $value, CustomFieldDefinition $definition): void
    {
        if (! $this->passesNullableRequiredCheck($value, $definition)) {
            return;
        }

        Temporal::normalizeRange($value, $definition, $this->getName());
    }

    public function cast(mixed $value, ?CustomFieldDefinition $definition = null): mixed
    {
        if ($value === null || $value === '' || $value === []) {
            return null;
        }

        return Temporal::normalizeRange($value, $definition ?? new CustomFieldDefinition, $this->getName());
    }

    public function getIndexColumn(?CustomFieldDefinition $definition = null): string
    {
        return 'value_json';
    }

    private function passesNullableRequiredCheck(mixed $value, CustomFieldDefinition $definition): bool
    {
        if ($value !== null && $value !== '' && $value !== []) {
            return true;
        }

        if ($definition->getValidationRule('required', false)) {
            throw ValidationException::withMessages([
                "custom.{$definition->field_name}" => ['The field is required.'],
            ]);
        }

        return false;
    }
}
