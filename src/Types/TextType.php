<?php

namespace Yezper\LaravelCustomFields\Types;

use Yezper\LaravelCustomFields\Models\CustomFieldDefinition;

class TextType extends StringType
{
    public function getName(): string
    {
        return 'text';
    }

    public function getLabel(): string
    {
        return 'Text';
    }

    public function getDefaultConfig(): array
    {
        return ['max_length' => null];
    }

    public function getIndexColumn(?CustomFieldDefinition $definition = null): string
    {
        return 'value_text';
    }
}
