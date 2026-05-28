<?php

namespace Yezper\LaravelCustomFields\Types;

use InvalidArgumentException;
use Yezper\LaravelCustomFields\Contracts\CustomFieldTypeHandler;
use Yezper\LaravelCustomFields\Models\CustomFieldDefinition;
use Yezper\LaravelCustomFields\Types\Concerns\ValidatesRequired;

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
