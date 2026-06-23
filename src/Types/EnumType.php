<?php

namespace ByJesper\LaravelCustomFields\Types;

class EnumType extends SelectType
{
    #[\Override]
    public function getName(): string
    {
        return 'enum';
    }

    #[\Override]
    public function getLabel(): string
    {
        return 'Enum (compatibility alias)';
    }
}
