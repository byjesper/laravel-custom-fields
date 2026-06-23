<?php

namespace ByJesper\LaravelCustomFields\Types;

use ByJesper\LaravelCustomFields\Contracts\CustomFieldTypeHandler;
use ByJesper\LaravelCustomFields\Models\CustomFieldDefinition;
use ByJesper\LaravelCustomFields\Types\Concerns\ValidatesRequired;
use InvalidArgumentException;

class BooleanType implements CustomFieldTypeHandler
{
    use ValidatesRequired;

    public function getName(): string
    {
        return 'boolean';
    }

    public function getLabel(): string
    {
        return 'Boolean';
    }

    public function getDefaultConfig(): array
    {
        return ['display_as' => 'toggle'];
    }

    public function validate(mixed $value, CustomFieldDefinition $definition): void
    {
        if (! $this->passesNullableRequiredCheck($value, $definition)) {
            return;
        }

        if (! is_bool($value) && ! in_array($value, [0, 1, '0', '1'], true)) {
            throw new InvalidArgumentException('Value must be a boolean.');
        }
    }

    public function cast(mixed $value, ?CustomFieldDefinition $definition = null): mixed
    {
        return $value === null ? null : filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    public function getIndexColumn(?CustomFieldDefinition $definition = null): string
    {
        return 'value_boolean';
    }
}
