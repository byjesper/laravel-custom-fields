<?php

namespace Yezper\LaravelCustomFields\Types;

use InvalidArgumentException;
use Yezper\LaravelCustomFields\Contracts\CustomFieldTypeHandler;
use Yezper\LaravelCustomFields\Models\CustomFieldDefinition;
use Yezper\LaravelCustomFields\Types\Concerns\ValidatesRequired;

class SelectType implements CustomFieldTypeHandler
{
    use ValidatesRequired;

    public function getName(): string
    {
        return 'select';
    }

    public function getLabel(): string
    {
        return 'Select';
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

        $allowed = collect($definition->getConfigValue('options', []))->pluck('value')->all();

        if (! in_array($value, $allowed, true)) {
            throw new InvalidArgumentException('Value is not a valid option.');
        }
    }

    public function cast(mixed $value, ?CustomFieldDefinition $definition = null): mixed
    {
        return $value === null ? null : (string) $value;
    }

    public function getIndexColumn(?CustomFieldDefinition $definition = null): string
    {
        return 'value_string';
    }
}
