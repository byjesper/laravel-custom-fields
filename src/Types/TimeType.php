<?php

namespace ByJesper\LaravelCustomFields\Types;

use ByJesper\LaravelCustomFields\Contracts\CustomFieldTypeHandler;
use ByJesper\LaravelCustomFields\Models\CustomFieldDefinition;
use ByJesper\LaravelCustomFields\Support\Temporal;
use ByJesper\LaravelCustomFields\Types\Concerns\ValidatesRequired;

class TimeType implements CustomFieldTypeHandler
{
    use ValidatesRequired;

    public function getName(): string
    {
        return 'time';
    }

    public function getLabel(): string
    {
        return 'Time';
    }

    public function getDefaultConfig(): array
    {
        return [];
    }

    public function validate(mixed $value, CustomFieldDefinition $definition): void
    {
        if (! $this->passesNullableRequiredCheck($value, $definition)) {
            return;
        }

        Temporal::validateTime($value, $definition);
    }

    public function cast(mixed $value, ?CustomFieldDefinition $definition = null): mixed
    {
        return $value === null ? null : (string) $value;
    }

    public function getIndexColumn(?CustomFieldDefinition $definition = null): string
    {
        return 'value_time';
    }
}
