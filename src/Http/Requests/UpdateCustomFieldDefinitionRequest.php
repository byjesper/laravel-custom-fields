<?php

namespace Yezper\LaravelCustomFields\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Yezper\LaravelCustomFields\Services\CustomFieldTypeRegistry;

class UpdateCustomFieldDefinitionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'entity_type' => ['sometimes', 'required', 'string', Rule::in(config('custom-fields.entities.enabled', []))],
            'field_name' => ['sometimes', 'required', 'string', 'max:255', 'regex:/^[a-z0-9_]+$/'],
            'field_label' => ['sometimes', 'required', 'array'],
            'field_type' => ['sometimes', 'required', 'string', Rule::in(array_keys(app(CustomFieldTypeRegistry::class)->options()))],
            'config' => ['nullable', 'array'],
            'validation_rules' => ['nullable', 'array'],
            'conditional_visibility' => ['nullable', 'array'],
            'default_value' => ['nullable'],
            'group_level_1' => ['nullable', 'string', 'max:255'],
            'group_level_2' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
