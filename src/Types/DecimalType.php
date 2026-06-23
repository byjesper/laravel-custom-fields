<?php

namespace ByJesper\LaravelCustomFields\Types;

use ByJesper\LaravelCustomFields\Contracts\CustomFieldTypeHandler;
use ByJesper\LaravelCustomFields\Models\CustomFieldDefinition;
use ByJesper\LaravelCustomFields\Types\Concerns\ValidatesRequired;
use InvalidArgumentException;

class DecimalType implements CustomFieldTypeHandler
{
    use ValidatesRequired;

    public function getName(): string
    {
        return 'decimal';
    }

    public function getLabel(): string
    {
        return 'Decimal';
    }

    public function getDefaultConfig(): array
    {
        return ['precision' => 10, 'scale' => 2, 'min' => null, 'max' => null];
    }

    public function validate(mixed $value, CustomFieldDefinition $definition): void
    {
        if (! $this->passesNullableRequiredCheck($value, $definition)) {
            return;
        }

        if (! is_numeric($value)) {
            throw new InvalidArgumentException('Value must be numeric.');
        }

        $floatValue = (float) $value;
        $min = $definition->getConfigValue('min');
        $max = $definition->getConfigValue('max');
        $scale = $definition->getConfigValue('scale', config('custom-fields.decimal.scale', 4));

        if ($min !== null && $floatValue < (float) $min) {
            throw new InvalidArgumentException("Value must be at least {$min}.");
        }

        if ($max !== null && $floatValue > (float) $max) {
            throw new InvalidArgumentException("Value must not exceed {$max}.");
        }

        $scaled = round($floatValue, (int) $scale);
        if (abs($scaled - $floatValue) > PHP_FLOAT_EPSILON) {
            throw new InvalidArgumentException("Value must have at most {$scale} decimal places.");
        }
    }

    public function cast(mixed $value, ?CustomFieldDefinition $definition = null): mixed
    {
        return $value === null ? null : (float) $value;
    }

    public function getIndexColumn(?CustomFieldDefinition $definition = null): string
    {
        return 'value_decimal';
    }
}
