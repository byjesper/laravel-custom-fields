<?php

namespace ByJesper\LaravelCustomFields\Http\Resources;

use ByJesper\LaravelCustomFields\Models\CustomFieldDefinition;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin CustomFieldDefinition
 */
class CustomFieldDefinitionResource extends JsonResource
{
    /** @return array<string, mixed> */
    #[\Override]
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            config('custom-fields.tenancy.column', 'tenant_id') => $this->{config('custom-fields.tenancy.column', 'tenant_id')} ?? null,
            config('custom-fields.teams.column', 'team_id') => $this->{config('custom-fields.teams.column', 'team_id')} ?? null,
            'entity_type' => $this->entity_type,
            'field_name' => $this->field_name,
            'field_label' => $this->field_label,
            'field_type' => $this->field_type,
            'config' => $this->config,
            'validation_rules' => $this->validation_rules,
            'conditional_visibility' => $this->conditional_visibility,
            'default_value' => $this->default_value,
            'group_level_1' => $this->group_level_1,
            'group_level_2' => $this->group_level_2,
            'sort_order' => $this->sort_order,
            'is_active' => $this->is_active,
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
