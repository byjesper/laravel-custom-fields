<?php

namespace Yezper\LaravelCustomFields\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Yezper\LaravelCustomFields\Models\CustomFieldDefinition;

class CustomFieldQueryBuilder
{
    public function applyFilter(Builder $query, string $entityType, string $fieldName, string $operator, mixed $value): Builder
    {
        $context = app(ContextResolver::class)->current()->attributes();
        $definition = $this->resolveDefinition($entityType, $fieldName);

        if ($definition === null) {
            return $query;
        }

        $registry = app(CustomFieldTypeRegistry::class);
        $handler = $registry->get($definition->field_type);
        $column = $handler->getIndexColumn($definition);
        $casted = $this->castValue($operator, $value, $definition, $column);
        $table = $query->getModel()->getTable();

        return $query->whereExists(
            fn (QueryBuilder $sub): QueryBuilder => $this->buildSubquery(
                $sub,
                $context,
                $entityType,
                $definition->id,
                $column,
                $definition,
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

    /**
     * @param  array<string, mixed>  $context
     */
    private function buildSubquery(
        QueryBuilder $sub,
        array $context,
        string $entityType,
        string $definitionId,
        string $column,
        CustomFieldDefinition $definition,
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

        // This is a raw subquery, so the model-level context scope does not apply.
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
            'range_contains' => $this->whereRangeContains($sub, $indexTable, $column, $definition, $casted),
            'range_overlaps' => $this->whereRangeOverlaps($sub, $indexTable, $column, $definition, $casted),
            'range_within' => $this->whereRangeWithin($sub, $indexTable, $column, $definition, $casted),
            default => $sub->where("{$indexTable}.{$column}", '=', $casted),
        };

        return $sub;
    }

    private function castValue(string $operator, mixed $value, CustomFieldDefinition $definition, string $column): mixed
    {
        $handler = app(CustomFieldTypeRegistry::class)->get($definition->field_type);
        $sync = app(CustomFieldSyncService::class);

        if ($operator === 'range') {
            $values = is_array($value) ? array_values($value) : [$value, $value];

            return array_map(
                fn (mixed $rangeValue): mixed => $sync->formatForColumn($handler->cast($rangeValue, $definition), $column),
                $values,
            );
        }

        if ($operator === 'in') {
            $values = is_array($value) ? $value : [$value];

            return array_map(
                fn (mixed $item): mixed => $sync->formatForColumn($handler->cast($item, $definition), $column),
                $values,
            );
        }

        if (in_array($operator, ['range_overlaps', 'range_within'], true)) {
            return $handler->cast($value, $definition);
        }

        if ($operator === 'range_contains') {
            return $this->castRangePoint($value, $definition);
        }

        return $sync->formatForColumn($handler->cast($value, $definition), $column);
    }

    private function castRangePoint(mixed $value, CustomFieldDefinition $definition): string
    {
        $handler = app(CustomFieldTypeRegistry::class)->get(match ($definition->field_type) {
            'date_range' => 'date',
            'datetime_range' => 'datetime',
            'time_range' => 'time',
            default => $definition->field_type,
        });

        return (string) $handler->cast($value, $definition);
    }

    private function whereRangeContains(QueryBuilder $sub, string $indexTable, string $column, CustomFieldDefinition $definition, mixed $point): void
    {
        if ($definition->field_type === 'time_range' && $definition->getConfigValue('allow_overnight', false)) {
            $start = "{$indexTable}.{$column}->>'start'";
            $end = "{$indexTable}.{$column}->>'end'";

            $sub->whereRaw(
                "(({$start} <= {$end} AND {$start} <= ? AND {$end} >= ?) OR ({$start} > {$end} AND ({$start} <= ? OR {$end} >= ?)))",
                [$point, $point, $point, $point],
            );

            return;
        }

        $sub->whereRaw(
            "{$indexTable}.{$column}->>'start' <= ? AND {$indexTable}.{$column}->>'end' >= ?",
            [$point, $point],
        );
    }

    private function whereRangeOverlaps(QueryBuilder $sub, string $indexTable, string $column, CustomFieldDefinition $definition, mixed $range): void
    {
        $start = $range['start'];
        $end = $range['end'];

        if ($definition->field_type === 'time_range' && $definition->getConfigValue('allow_overnight', false)) {
            $jsonStart = "{$indexTable}.{$column}->>'start'";
            $jsonEnd = "{$indexTable}.{$column}->>'end'";

            if ($start <= $end) {
                $sub->whereRaw(
                    "(({$jsonStart} <= {$jsonEnd} AND {$jsonStart} <= ? AND {$jsonEnd} >= ?) OR ({$jsonStart} > {$jsonEnd} AND ({$jsonStart} <= ? OR {$jsonEnd} >= ?)))",
                    [$end, $start, $end, $start],
                );
            } else {
                $sub->whereRaw(
                    "(({$jsonStart} <= {$jsonEnd} AND ({$jsonEnd} >= ? OR {$jsonStart} <= ?)) OR ({$jsonStart} > {$jsonEnd}))",
                    [$start, $end],
                );
            }

            return;
        }

        $sub->whereRaw(
            "{$indexTable}.{$column}->>'start' <= ? AND {$indexTable}.{$column}->>'end' >= ?",
            [$end, $start],
        );
    }

    private function whereRangeWithin(QueryBuilder $sub, string $indexTable, string $column, CustomFieldDefinition $definition, mixed $range): void
    {
        $start = $range['start'];
        $end = $range['end'];

        if ($definition->field_type === 'time_range' && $definition->getConfigValue('allow_overnight', false)) {
            $jsonStart = "{$indexTable}.{$column}->>'start'";
            $jsonEnd = "{$indexTable}.{$column}->>'end'";

            if ($start <= $end) {
                $sub->whereRaw(
                    "{$jsonStart} <= {$jsonEnd} AND {$jsonStart} >= ? AND {$jsonEnd} <= ?",
                    [$start, $end],
                );
            } else {
                $sub->whereRaw(
                    "(({$jsonStart} <= {$jsonEnd} AND ({$jsonStart} >= ? OR {$jsonEnd} <= ?)) OR ({$jsonStart} > {$jsonEnd} AND {$jsonStart} >= ? AND {$jsonEnd} <= ?))",
                    [$start, $end, $start, $end],
                );
            }

            return;
        }

        $sub->whereRaw(
            "{$indexTable}.{$column}->>'start' >= ? AND {$indexTable}.{$column}->>'end' <= ?",
            [$start, $end],
        );
    }

    private function resolveDefinition(string $entityType, string $fieldName): mixed
    {
        $definitionClass = config('custom-fields.models.definition');
        $query = $definitionClass::query()
            ->where('entity_type', $entityType)
            ->where('field_name', $fieldName);

        return $query->first();
    }
}
