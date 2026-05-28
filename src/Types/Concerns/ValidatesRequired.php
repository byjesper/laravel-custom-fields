<?php

namespace Yezper\LaravelCustomFields\Types\Concerns;

use Illuminate\Validation\ValidationException;
use Yezper\LaravelCustomFields\Models\CustomFieldDefinition;

trait ValidatesRequired
{
    protected function passesNullableRequiredCheck(mixed $value, CustomFieldDefinition $definition): bool
    {
        if ($value !== null && $value !== '') {
            return true;
        }

        if ($definition->getValidationRule('required', false)) {
            throw ValidationException::withMessages([
                "custom.{$definition->field_name}" => ['The field is required.'],
            ]);
        }

        return false;
    }
}
