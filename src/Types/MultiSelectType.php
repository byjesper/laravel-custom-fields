<?php

namespace ByJesper\LaravelCustomFields\Types;

use ByJesper\LaravelCustomFields\Contracts\CustomFieldTypeHandler;
use ByJesper\LaravelCustomFields\Models\CustomFieldDefinition;
use ByJesper\LaravelCustomFields\Types\Concerns\ValidatesRequired;
use InvalidArgumentException;

class MultiSelectType implements CustomFieldTypeHandler
{
    use ValidatesRequired;

    public function getName(): string
    {
        return 'multi_select';
    }

    public function getLabel(): string
    {
        return 'Multi-select';
    }

    public function getDefaultConfig(): array
    {
        return ['options' => []];
    }

    public function validate(mixed $value, CustomFieldDefinition $definition): void
    {
        if (! $this->passesNullableRequiredCheck($value, $definition)) {
            return;
        }

        if (! is_array($value)) {
            throw new InvalidArgumentException('Value must be an array.');
        }

        $allowed = collect($definition->getConfigValue('options', []))->pluck('value')->all();

        foreach ($value as $item) {
            if (! in_array($item, $allowed, true)) {
                throw new InvalidArgumentException("Value '{$item}' is not a valid option.");
            }
        }
    }

    public function cast(mixed $value, ?CustomFieldDefinition $definition = null): mixed
    {
        if ($value === null) {
            return null;
        }

        if (is_string($value)) {
            return [$value];
        }

        return array_values((array) $value);
    }

    public function getIndexColumn(?CustomFieldDefinition $definition = null): string
    {
        return 'value_json';
    }
}
