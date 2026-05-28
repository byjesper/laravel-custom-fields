<?php

namespace Yezper\LaravelCustomFields\Types;

use InvalidArgumentException;
use Yezper\LaravelCustomFields\Contracts\CustomFieldTypeHandler;
use Yezper\LaravelCustomFields\Models\CustomFieldDefinition;
use Yezper\LaravelCustomFields\Types\Concerns\ValidatesRequired;

class JsonType implements CustomFieldTypeHandler
{
    use ValidatesRequired;

    public function getName(): string
    {
        return 'json';
    }

    public function getLabel(): string
    {
        return 'JSON';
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

        if (! is_array($value)) {
            throw new InvalidArgumentException('Value must be JSON-compatible array data.');
        }
    }

    public function cast(mixed $value, ?CustomFieldDefinition $definition = null): mixed
    {
        return $value;
    }

    public function getIndexColumn(?CustomFieldDefinition $definition = null): string
    {
        return 'value_json';
    }
}
