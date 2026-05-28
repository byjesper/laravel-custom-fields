<?php

namespace Yezper\LaravelCustomFields\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;

class CustomFieldQueryBuilder
{
    public function applyFilter(Builder $query, string $entityType, string $fieldName, string $operator, mixed $value): Builder
    {
        $context = app(ContextResolver::class)->current()->attributes();
        $definition = $this->resolveDefinition($context, $entityType, $fieldName);

        if ($definition === null) {
            return $query;
        }

        $registry = app(CustomFieldTypeRegistry::class);
        $handler = $registry->get($definition->field_type);
        $column = $handler->getIndexColumn($definition);
        $casted = $operator === 'range'
            ? $value
            : app(CustomFieldSyncService::class)->formatForColumn($handler->cast($value, $definition), $column);
        $table = $query->getModel()->getTable();

        return $query->whereExists(
            fn (QueryBuilder $sub): QueryBuilder => $this->buildSubquery(
                $sub,
                $context,
                $entityType,
                $definition->id,
                $column,
                $operator,
                $casted,
                $table,
            )
        );
    }

    /** @param array<int, array{field: string, operator: string, value: mixed}> $filters */
    public function applyFilters(Builder $query, string $entityType, array $filters): Builder
    {
        foreach ($filters as $filter) {
            $query = $this->applyFilter($query, $entityType, $filter['field'], $filter['operator'], $filter['value']);
        }

        return $query;
    }

    private function buildSubquery(
        QueryBuilder $sub,
        array $context,
        string $entityType,
        string $definitionId,
        string $column,
        string $operator,
        mixed $casted,
        string $table,
    ): QueryBuilder {
        $indexTable = config('custom-fields.tables.index_values');

        $sub->from($indexTable)
            ->whereColumn("{$indexTable}.entity_id", "{$table}.id")
            ->where("{$indexTable}.entity_type", $entityType)
            ->where("{$indexTable}.definition_id", $definitionId)
            ->whereNull("{$indexTable}.valid_to");

        foreach ($context as $contextColumn => $contextValue) {
            $sub->where("{$indexTable}.{$contextColumn}", $contextValue);
        }

        match ($operator) {
            '=' => $sub->where("{$indexTable}.{$column}", '=', $casted),
            '!=' => $sub->where("{$indexTable}.{$column}", '!=', $casted),
            '<' => $sub->where("{$indexTable}.{$column}", '<', $casted),
            '>' => $sub->where("{$indexTable}.{$column}", '>', $casted),
            '<=' => $sub->where("{$indexTable}.{$column}", '<=', $casted),
            '>=' => $sub->where("{$indexTable}.{$column}", '>=', $casted),
            'in' => $sub->whereIn("{$indexTable}.{$column}", is_array($casted) ? $casted : [$casted]),
            'like' => $sub->where("{$indexTable}.{$column}", 'like', "%{$casted}%"),
            'contains' => $sub->whereRaw("{$indexTable}.{$column} @> ?::jsonb", [json_encode(is_array($casted) ? $casted : [$casted])]),
            'range' => $sub->whereBetween("{$indexTable}.{$column}", is_array($casted) ? $casted : [$casted, $casted]),
            default => $sub->where("{$indexTable}.{$column}", '=', $casted),
        };

        return $sub;
    }

    private function resolveDefinition(array $context, string $entityType, string $fieldName): mixed
    {
        $definitionClass = config('custom-fields.models.definition');
        $query = $definitionClass::query()
            ->where('entity_type', $entityType)
            ->where('field_name', $fieldName);

        foreach ($context as $column => $value) {
            $query->where($column, $value);
        }

        return $query->first();
    }
}
