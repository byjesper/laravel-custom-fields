<?php

namespace ByJesper\LaravelCustomFields\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use InvalidArgumentException;
use ByJesper\LaravelCustomFields\Models\CustomFieldDefinition;

class CustomFieldQueryBuilder
{
    private const array EQUALITY_OPERATORS = ['=', '!='];

    private const array COMPARISON_OPERATORS = ['<', '>', '<=', '>='];

    private const array SET_OPERATORS = ['in'];

    private const array STRING_OPERATORS = ['like'];

    private const array JSON_OPERATORS = ['contains'];

    private const array RANGE_OPERATORS = ['range', 'range_contains', 'range_overlaps', 'range_within'];

    private const array NULL_OPERATORS = ['is_null', 'is_not_null'];

    /** @var array<int, string> */
    private const array SUPPORTED_OPERATORS = [
        ...self::EQUALITY_OPERATORS,
        ...self::COMPARISON_OPERATORS,
        ...self::SET_OPERATORS,
        ...self::STRING_OPERATORS,
        ...self::JSON_OPERATORS,
        ...self::RANGE_OPERATORS,
        ...self::NULL_OPERATORS,
    ];

    public function applyFilter(Builder $query, string $entityType, string $fieldName, string $operator, mixed $value, string $boolean = 'and'): Builder
    {
        $operator = $this->normalizeOperator($operator);
        $this->guardAgainstAmbiguousNull($fieldName, $operator, $value);

        $context = app(ContextResolver::class)->current()->attributes();
        $definition = $this->resolveDefinition($entityType, $fieldName);

        if ($definition === null) {
            return $query;
        }

        $registry = app(CustomFieldTypeRegistry::class);
        $handler = $registry->get($definition->field_type);
        $column = $handler->getIndexColumn($definition);
        $casted = $this->isNullOperator($operator)
            ? null
            : $this->castValue($operator, $value, $definition, $column);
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
            ),
            $boolean,
        );
    }

    /** @param array<array-key, mixed> $filters */
    public function applyFilters(Builder $query, string $entityType, array $filters, string $boolean = 'and'): Builder
    {
        $filters = $this->normalizeFilters($filters);

        if ($filters === []) {
            return $query;
        }

        $method = $boolean === 'or' ? 'orWhere' : 'where';

        return $query->{$method}(function (Builder $group) use ($entityType, $filters): void {
            foreach ($filters as $filter) {
                $this->applyFilter($group, $entityType, $filter['field'], $filter['operator'], $filter['value']);
            }
        });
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
            'is_null' => $sub->whereNull("{$indexTable}.{$column}"),
            'is_not_null' => $sub->whereNotNull("{$indexTable}.{$column}"),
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

    /**
     * @param  array<array-key, mixed>  $filters
     * @return array<int, array{field: string, operator: string, value: mixed}>
     */
    private function normalizeFilters(array $filters): array
    {
        $normalized = [];

        foreach ($filters as $field => $filter) {
            $normalized[] = is_int($field)
                ? $this->normalizeExplicitFilter($filter)
                : $this->normalizeShorthandFilter((string) $field, $filter);
        }

        return $normalized;
    }

    /** @return array{field: string, operator: string, value: mixed} */
    private function normalizeExplicitFilter(mixed $filter): array
    {
        if (! is_array($filter) || ! array_key_exists('field', $filter) || ! array_key_exists('operator', $filter)) {
            throw new InvalidArgumentException('Custom field filters must include field, operator, and value keys.');
        }

        $operator = $this->normalizeOperator((string) $filter['operator']);

        if (! array_key_exists('value', $filter) && ! $this->isNullOperator($operator)) {
            throw new InvalidArgumentException("Custom field filter [{$filter['field']}] must include a value for operator [{$operator}].");
        }

        return [
            'field' => (string) $filter['field'],
            'operator' => $operator,
            'value' => $filter['value'] ?? null,
        ];
    }

    /** @return array{field: string, operator: string, value: mixed} */
    private function normalizeShorthandFilter(string $field, mixed $filter): array
    {
        if ($filter === null) {
            throw new InvalidArgumentException("Custom field filter [{$field}] cannot use bare null; use ['is_null'] or ['is_not_null'].");
        }

        if (! $this->isOperatorTuple($filter)) {
            return [
                'field' => $field,
                'operator' => '=',
                'value' => $filter,
            ];
        }

        $operator = $this->normalizeOperator((string) $filter[0]);

        if ($this->isNullOperator($operator)) {
            return [
                'field' => $field,
                'operator' => $operator,
                'value' => null,
            ];
        }

        if (! array_key_exists(1, $filter)) {
            throw new InvalidArgumentException("Custom field filter [{$field}] must include a value for operator [{$operator}].");
        }

        return [
            'field' => $field,
            'operator' => $operator,
            'value' => $filter[1],
        ];
    }

    private function isOperatorTuple(mixed $filter): bool
    {
        return is_array($filter)
            && array_is_list($filter)
            && array_key_exists(0, $filter)
            && is_string($filter[0])
            && in_array(strtolower($filter[0]), self::SUPPORTED_OPERATORS, true);
    }

    private function normalizeOperator(string $operator): string
    {
        $operator = strtolower($operator);

        if (! in_array($operator, self::SUPPORTED_OPERATORS, true)) {
            throw new InvalidArgumentException("Unsupported custom field filter operator [{$operator}].");
        }

        return $operator;
    }

    private function guardAgainstAmbiguousNull(string $field, string $operator, mixed $value): void
    {
        if ($value !== null || $this->isNullOperator($operator)) {
            return;
        }

        throw new InvalidArgumentException("Custom field filter [{$field}] cannot compare null; use ['is_null'] or ['is_not_null'].");
    }

    private function isNullOperator(string $operator): bool
    {
        return in_array($operator, self::NULL_OPERATORS, true);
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
