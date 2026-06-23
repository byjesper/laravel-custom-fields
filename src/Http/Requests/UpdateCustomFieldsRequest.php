<?php

namespace ByJesper\LaravelCustomFields\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCustomFieldsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'custom_fields' => ['required', 'array'],
        ];
    }
}
