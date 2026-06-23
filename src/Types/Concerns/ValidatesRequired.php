<?php

namespace ByJesper\LaravelCustomFields\Types\Concerns;

use ByJesper\LaravelCustomFields\Models\CustomFieldDefinition;
use Illuminate\Validation\ValidationException;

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
