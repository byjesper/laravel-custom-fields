<?php

namespace ByJesper\LaravelCustomFields\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use InvalidArgumentException;
use ByJesper\LaravelCustomFields\Services\CustomFieldTypeRegistry;
use ByJesper\LaravelCustomFields\Support\Temporal;

class StoreCustomFieldDefinitionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'entity_type' => ['required', 'string', Rule::in(config('custom-fields.entities.enabled', []))],
            'field_name' => ['required', 'string', 'max:255', 'regex:/^[a-z0-9_]+$/'],
            'field_label' => ['required', 'array'],
            'field_type' => ['required', 'string', Rule::in(array_keys(app(CustomFieldTypeRegistry::class)->options()))],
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

    /** @return array<int, callable> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                try {
                    Temporal::validateDefinitionRules(
                        (string) $this->input('field_type'),
                        $this->input('validation_rules', []),
                        $this->input('config', []),
                    );
                } catch (InvalidArgumentException $e) {
                    $validator->errors()->add('validation_rules', $e->getMessage());
                }
            },
        ];
    }
}
