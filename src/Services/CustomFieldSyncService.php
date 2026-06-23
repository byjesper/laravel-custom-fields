<?php

namespace ByJesper\LaravelCustomFields\Services;

use ByJesper\LaravelCustomFields\Models\CustomFieldDefinition;
use ByJesper\LaravelCustomFields\Scopes\ContextScope;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class CustomFieldSyncService
{
    /**
     * @param  array<string, mixed>  $changedFields
     * @param  array<int, string>  $deletedFields
     */
    public function syncToIndex(Model $entity, array $changedFields, array $deletedFields): void
    {
        if (! method_exists($entity, 'getCustomFieldEntityType')) {
            return;
        }

        $context = app(ContextResolver::class)->forModel($entity);
        $entityType = $entity->getCustomFieldEntityType();
        $entityId = $entity->getKey();
        $now = now();

        DB::transaction(function () use ($context, $entityType, $entityId, $changedFields, $deletedFields, $now): void {
            $definitions = $this->resolveDefinitions($context->attributes(), $entityType, array_merge(array_keys($changedFields), $deletedFields));

            foreach ($changedFields as $fieldName => $value) {
                $definition = $definitions[$fieldName] ?? null;

                if ($definition === null) {
                    continue;
                }

                $this->expireActiveRow($context->attributes(), $definition->id, (string) $entityId, $now);
                $this->insertNewRow($context->attributes(), $definition, (string) $entityId, $value, $now);
            }

            foreach ($deletedFields as $fieldName) {
                $definition = $definitions[$fieldName] ?? null;

                if ($definition !== null) {
                    $this->expireActiveRow($context->attributes(), $definition->id, (string) $entityId, $now);
                }
            }
        });
    }

    /**
     * @param  array<string, mixed>|string|null  $context
     * @param  array<int, string>  $fieldNames
     * @return array<string, CustomFieldDefinition>
     */
    private function resolveDefinitions(array|string|null $context, string $entityType, array $fieldNames): array
    {
        if ($fieldNames === []) {
            return [];
        }

        if (is_string($context)) {
            $context = [config('custom-fields.tenancy.column', 'tenant_id') => $context];
        }

        $context ??= [];

        $definitionClass = config('custom-fields.models.definition');
        $query = $definitionClass::withoutGlobalScope(ContextScope::class)
            ->where('entity_type', $entityType)
            ->whereIn('field_name', $fieldNames);

        foreach ($context as $column => $value) {
            $query->where($column, $value);
        }

        return $query->get()->keyBy('field_name')->all();
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function expireActiveRow(array $context, string $definitionId, string $entityId, CarbonInterface $now): void
    {
        $indexValueClass = config('custom-fields.models.index_value');

        $query = $indexValueClass::withoutGlobalScope(ContextScope::class)
            ->where('definition_id', $definitionId)
            ->where('entity_id', $entityId)
            ->whereNull('valid_to');

        foreach ($context as $column => $value) {
            $query->where($column, $value);
        }

        $query->update(['valid_to' => $now]);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function insertNewRow(array $context, CustomFieldDefinition $definition, string $entityId, mixed $value, CarbonInterface $now): void
    {
        $registry = app(CustomFieldTypeRegistry::class);
        $handler = $registry->get($definition->field_type);
        $column = $handler->getIndexColumn($definition);
        $casted = $handler->cast($value, $definition);

        $attributes = array_merge($context, [
            'definition_id' => $definition->id,
            'entity_type' => $definition->entity_type,
            'entity_id' => $entityId,
            'valid_from' => $now,
            'valid_to' => null,
        ]);

        $attributes[$column] = $this->formatForColumn($casted, $column);

        try {
            config('custom-fields.models.index_value')::create($attributes);
        } catch (UniqueConstraintViolationException) {
            //
        }
    }

    public function formatForColumn(mixed $value, string $column): mixed
    {
        return match ($column) {
            'value_string', 'value_text', 'value_time', 'value_uuid' => $value === null ? null : (string) $value,
            'value_integer' => $value === null ? null : (int) $value,
            'value_decimal' => $value === null ? null : (float) $value,
            'value_boolean' => $value === null ? null : (bool) $value,
            'value_date' => $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : $value,
            'value_datetime' => $value instanceof \DateTimeInterface ? $value->format('Y-m-d H:i:s') : $value,
            'value_json' => $value,
            default => $value,
        };
    }
}
