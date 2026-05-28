<?php

namespace Yezper\LaravelCustomFields\Types;

class EnumType extends SelectType
{
    public function getName(): string
    {
        return 'enum';
    }

    public function getLabel(): string
    {
        return 'Enum (compatibility alias)';
    }
}
