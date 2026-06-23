<?php

namespace ByJesper\LaravelCustomFields\Contracts;

use ByJesper\LaravelCustomFields\Models\CustomFieldDefinition;

interface CustomFieldTypeHandler
{
    public function getName(): string;

    public function getLabel(): string;

    /** @return array<string, mixed> */
    public function getDefaultConfig(): array;

    public function validate(mixed $value, CustomFieldDefinition $definition): void;

    public function cast(mixed $value, ?CustomFieldDefinition $definition = null): mixed;

    public function getIndexColumn(?CustomFieldDefinition $definition = null): string;
}
