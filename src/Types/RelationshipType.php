<?php

namespace ByJesper\LaravelCustomFields\Types;

use ByJesper\LaravelCustomFields\Contracts\CustomFieldTypeHandler;
use ByJesper\LaravelCustomFields\Models\CustomFieldDefinition;
use ByJesper\LaravelCustomFields\Types\Concerns\ValidatesRequired;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

class RelationshipType implements CustomFieldTypeHandler
{
    use ValidatesRequired;

    public function getName(): string
    {
        return 'relationship';
    }

    public function getLabel(): string
    {
        return 'Relationship';
    }

    public function getDefaultConfig(): array
    {
        return ['target_entity' => null, 'display_field' => 'name', 'target_key_type' => 'uuid'];
    }

    public function validate(mixed $value, CustomFieldDefinition $definition): void
    {
        if (! $this->passesNullableRequiredCheck($value, $definition)) {
            return;
        }

        $targetEntity = $definition->getConfigValue('target_entity');
        $modelClass = config("custom-fields.relationships.targets.{$targetEntity}.model");

        if (! is_string($modelClass) || ! is_a($modelClass, Model::class, true)) {
            throw new InvalidArgumentException("Unknown target entity: {$targetEntity}");
        }

        $query = $modelClass::query()->whereKey($value);

        $tenantColumn = config('custom-fields.tenancy.column', 'tenant_id');
        if (config('custom-fields.tenancy.enabled', false) && $definition->getAttribute($tenantColumn) !== null) {
            $query->where($tenantColumn, $definition->getAttribute($tenantColumn));
        }

        if (! $query->exists()) {
            throw new InvalidArgumentException('Referenced entity does not exist in this tenant.');
        }
    }

    public function cast(mixed $value, ?CustomFieldDefinition $definition = null): mixed
    {
        return $value === null ? null : (string) $value;
    }

    public function getIndexColumn(?CustomFieldDefinition $definition = null): string
    {
        return $definition?->getConfigValue('target_key_type', 'uuid') === 'uuid'
            ? 'value_uuid'
            : 'value_string';
    }
}
