<?php

namespace ByJesper\LaravelCustomFields\Types;

use ByJesper\LaravelCustomFields\Models\CustomFieldDefinition;

class TextType extends StringType
{
    #[\Override]
    public function getName(): string
    {
        return 'text';
    }

    #[\Override]
    public function getLabel(): string
    {
        return 'Text';
    }

    #[\Override]
    public function getDefaultConfig(): array
    {
        return ['max_length' => null];
    }

    #[\Override]
    public function getIndexColumn(?CustomFieldDefinition $definition = null): string
    {
        return 'value_text';
    }
}
