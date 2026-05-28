<?php

namespace Yezper\LaravelCustomFields\Types;

use InvalidArgumentException;
use Yezper\LaravelCustomFields\Contracts\CustomFieldTypeHandler;
use Yezper\LaravelCustomFields\Models\CustomFieldDefinition;
use Yezper\LaravelCustomFields\Types\Concerns\ValidatesRequired;

class DateTimeType implements CustomFieldTypeHandler
{
    use ValidatesRequired;

    public function getName(): string
    {
        return 'datetime';
    }

    public function getLabel(): string
    {
        return 'Date & time';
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

        if (! is_string($value) || strtotime($value) === false) {
            throw new InvalidArgumentException('Value must be a valid datetime.');
        }
    }

    public function cast(mixed $value, ?CustomFieldDefinition $definition = null): mixed
    {
        return $value === null ? null : (string) $value;
    }

    public function getIndexColumn(?CustomFieldDefinition $definition = null): string
    {
        return 'value_datetime';
    }
}
