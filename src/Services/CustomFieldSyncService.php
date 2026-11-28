<?php

namespace ByJesper\LaravelCustomFields\Services;

use ByJesper\LaravelCustomFields\Models\CustomFieldDefinition;
use ByJesper\LaravelCustomFields\Models\CustomFieldIndexValue;
use ByJesper\LaravelCustomFields\Scopes\ContextScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CustomFieldSyncService
{
    /**
     * Make the active index rows match the entity's stored custom field values.
     *
     * The values are re-read under a row lock rather than taken from the given
     * instance, so concurrent or out-of-order calls all converge on the stored state.
     */
    public function syncToIndex(Model $entity): void
    {
        if (! method_exists($entity, 'getCustomFieldEntityType')) {
            return;
        }

        $context = app(ContextResolver::class)->forModel($entity)->attributes();
        $entityType = $entity->getCustomFieldEntityType();
        $entityId = (string) $entity->getKey();

        $entity->getConnection()->transaction(function () use ($entity, $context, $entityType, $entityId): void {
            $values = $this->lockAndReadValues($entity);
            $indexedDefinitionIds = $this->activeRows($context, $entityType, $entityId)->pluck('definition_id')->all();

            if ($values === [] && $indexedDefinitionIds === []) {
                return;
            }

            $definitions = $this->resolveDefinitions($context, $entityType, array_keys($values));
            $now = now();
            $currentDefinitionIds = [];

            foreach ($values as $fieldName => $value) {
                $definition = $definitions[$fieldName] ?? null;

                if ($definition === null) {
                    continue;
                }

                $currentDefinitionIds[] = $definition->id;
                $column = app(CustomFieldTypeRegistry::class)->get($definition->field_type)->getIndexColumn($definition);
                $row = $this->newRow($context, $definition, $entityId, $column, $value);

                if (in_array($definition->id, $indexedDefinitionIds, true)) {
                    // The database compares, so the stored value needs no PHP-side normalisation.
                    $expired = $this->activeRows($context, $entityType, $entityId)
                        ->where('definition_id', $definition->id)
                        ->whereNot(fn (Builder $query) => $query->whereNullSafeEquals($column, $row->getAttributes()[$column]))
                        ->update(['valid_to' => $now]);

                    if ($expired === 0) {
                        continue;
                    }
                }

                $row->setAttribute('valid_from', $now)->save();
            }

            $this->activeRows($context, $entityType, $entityId)
                ->whereNotIn('definition_id', $currentDefinitionIds)
                ->update(['valid_to' => $now]);
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function lockAndReadValues(Model $entity): array
    {
        $stored = $entity->newQueryWithoutScopes()
            ->whereKey($entity->getKey())
            ->lockForUpdate()
            ->first()
            ?->getAttribute(config('custom-fields.value_column', 'custom_field_values'));

        if (is_string($stored)) {
            $stored = json_decode($stored, true);
        }

        $values = [];

        foreach (is_array($stored) ? $stored : [] as $fieldName => $wrapper) {
            $values[(string) $fieldName] = is_array($wrapper) ? ($wrapper['value'] ?? null) : $wrapper;
        }

        return $values;
    }

    /**
     * @param  array<string, string>  $context
     * @return Builder<CustomFieldIndexValue>
     */
    private function activeRows(array $context, string $entityType, string $entityId): Builder
    {
        /** @var class-string<CustomFieldIndexValue> $indexValueClass */
        $indexValueClass = config('custom-fields.models.index_value');

        $query = $indexValueClass::withoutGlobalScope(ContextScope::class)
            ->where('entity_type', $entityType)
            ->where('entity_id', $entityId)
            ->whereNull('valid_to');

        foreach ($context as $column => $value) {
            $query->where($column, $value);
        }

        return $query;
    }

    /**
     * @param  array<string, string>  $context
     * @param  array<int, string>  $fieldNames
     * @return array<string, CustomFieldDefinition>
     */
    private function resolveDefinitions(array $context, string $entityType, array $fieldNames): array
    {
        if ($fieldNames === []) {
            return [];
        }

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
     * @param  array<string, string>  $context
     */
    private function newRow(array $context, CustomFieldDefinition $definition, string $entityId, string $column, mixed $value): CustomFieldIndexValue
    {
        $casted = app(CustomFieldTypeRegistry::class)->get($definition->field_type)->cast($value, $definition);

        /** @var class-string<CustomFieldIndexValue> $indexValueClass */
        $indexValueClass = config('custom-fields.models.index_value');

        return new $indexValueClass(array_merge($context, [
            'definition_id' => $definition->id,
            'entity_type' => $definition->entity_type,
            'entity_id' => $entityId,
            'valid_to' => null,
            $column => $this->formatForColumn($casted, $column),
        ]));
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
