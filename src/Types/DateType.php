<?php

namespace Yezper\LaravelCustomFields\Types;

use Yezper\LaravelCustomFields\Contracts\CustomFieldTypeHandler;
use Yezper\LaravelCustomFields\Models\CustomFieldDefinition;
use Yezper\LaravelCustomFields\Support\Temporal;
use Yezper\LaravelCustomFields\Types\Concerns\ValidatesRequired;

class DateType implements CustomFieldTypeHandler
{
    use ValidatesRequired;

    public function getName(): string
    {
        return 'date';
    }

    public function getLabel(): string
    {
        return 'Date';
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

        Temporal::validateDate($value, $definition);
    }

    public function cast(mixed $value, ?CustomFieldDefinition $definition = null): mixed
    {
        return $value === null ? null : Temporal::normalizeDate($value);
    }

    public function getIndexColumn(?CustomFieldDefinition $definition = null): string
    {
        return 'value_date';
    }
}
