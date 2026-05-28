<?php

namespace Yezper\LaravelCustomFields\Types;

use InvalidArgumentException;
use Yezper\LaravelCustomFields\Contracts\CustomFieldTypeHandler;
use Yezper\LaravelCustomFields\Models\CustomFieldDefinition;
use Yezper\LaravelCustomFields\Types\Concerns\ValidatesRequired;

class IntegerType implements CustomFieldTypeHandler
{
    use ValidatesRequired;

    public function getName(): string
    {
        return 'integer';
    }

    public function getLabel(): string
    {
        return 'Integer';
    }

    public function getDefaultConfig(): array
    {
        return ['min' => null, 'max' => null];
    }

    public function validate(mixed $value, CustomFieldDefinition $definition): void
    {
        if (! $this->passesNullableRequiredCheck($value, $definition)) {
            return;
        }

        if (! is_int($value) && ! is_numeric($value)) {
            throw new InvalidArgumentException('Value must be an integer.');
        }

        $intValue = (int) $value;
        $min = $definition->getConfigValue('min');
        $max = $definition->getConfigValue('max');

        if ($min !== null && $intValue < (int) $min) {
            throw new InvalidArgumentException("Value must be at least {$min}.");
        }

        if ($max !== null && $intValue > (int) $max) {
            throw new InvalidArgumentException("Value must not exceed {$max}.");
        }
    }

    public function cast(mixed $value, ?CustomFieldDefinition $definition = null): mixed
    {
        return $value === null ? null : (int) $value;
    }

    public function getIndexColumn(?CustomFieldDefinition $definition = null): string
    {
        return 'value_integer';
    }
}
