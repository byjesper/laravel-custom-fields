<?php

namespace ByJesper\LaravelCustomFields\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use ByJesper\LaravelCustomFields\Models\CustomFieldDefinition;
use ByJesper\LaravelCustomFields\Services\CustomFieldQueryBuilder;
use ByJesper\LaravelCustomFields\Services\CustomFieldTypeRegistry;

trait HasCustomFields
{
    /** @var array<int, CustomFieldDefinition>|null */
    protected ?array $cachedCustomFieldDefinitions = null;

    public function initializeHasCustomFields(): void
    {
        $this->casts[config('custom-fields.value_column', 'custom_field_values')] = 'array';
    }

    public function getCustomFieldValues(): array
    {
        return $this->getAttribute(config('custom-fields.value_column', 'custom_field_values')) ?? [];
    }

    public function getCustomFieldValue(string $field): mixed
    {
        return data_get($this->getCustomFieldValues(), "{$field}.value");
    }

    public function setCustomFieldValue(string $field, mixed $value): void
    {
        $values = $this->getCustomFieldValues();
        $values[$field] = ['value' => $value];

        $this->setAttribute(config('custom-fields.value_column', 'custom_field_values'), $values);
    }

    /** @return array<int, CustomFieldDefinition> */
    public function getCustomFieldDefinitions(): array
    {
        if ($this->cachedCustomFieldDefinitions !== null) {
            return $this->cachedCustomFieldDefinitions;
        }

        $definitionClass = config('custom-fields.models.definition');

        $this->cachedCustomFieldDefinitions = $definitionClass::query()->active()
            ->forEntity($this->getCustomFieldEntityType())
            ->orderBy('group_level_1')
            ->orderBy('group_level_2')
            ->orderBy('sort_order')
            ->get()
            ->all();

        return $this->cachedCustomFieldDefinitions;
    }

    public function getCustomFieldEntityType(): string
    {
        if (property_exists($this, 'customFieldEntityType') && $this->customFieldEntityType !== null) {
            return $this->customFieldEntityType;
        }

        $mapped = array_search(static::class, config('custom-fields.entities.models', []), true);

        if (is_string($mapped)) {
            return $mapped;
        }

        throw new RuntimeException('Model '.static::class.' must set $customFieldEntityType or be mapped in custom-fields.entities.models.');
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeWhereCustomField(Builder $query, string $field, mixed $operator = null, mixed $value = null, string $boolean = 'and'): Builder
    {
        return $this->applyCustomFieldScope($query, $field, $operator, $value, func_num_args() >= 4, $boolean);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeOrWhereCustomField(Builder $query, string $field, mixed $operator = null, mixed $value = null): Builder
    {
        return $this->applyCustomFieldScope($query, $field, $operator, $value, func_num_args() >= 4, 'or');
    }

    /**
     * @param  Builder<static>  $query
     * @param  array<array-key, mixed>  $filters
     * @return Builder<static>
     */
    public function scopeWhereCustomFields(Builder $query, array $filters, string $boolean = 'and'): Builder
    {
        return app(CustomFieldQueryBuilder::class)->applyFilters(
            $query,
            $this->getCustomFieldEntityType(),
            $filters,
            $boolean,
        );
    }

    /**
     * @param  Builder<static>  $query
     * @param  array<array-key, mixed>  $filters
     * @return Builder<static>
     */
    public function scopeOrWhereCustomFields(Builder $query, array $filters): Builder
    {
        return $this->scopeWhereCustomFields($query, $filters, 'or');
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    private function applyCustomFieldScope(Builder $query, string $field, mixed $operator, mixed $value, bool $hasExplicitValue, string $boolean): Builder
    {
        [$operator, $value] = $this->normalizeCustomFieldScopeArguments($field, $operator, $value, $hasExplicitValue);

        return app(CustomFieldQueryBuilder::class)->applyFilter(
            $query,
            $this->getCustomFieldEntityType(),
            $field,
            $operator,
            $value,
            $boolean,
        );
    }

    /** @return array{0: string, 1: mixed} */
    private function normalizeCustomFieldScopeArguments(string $field, mixed $operator, mixed $value, bool $hasExplicitValue): array
    {
        if (! $hasExplicitValue && $operator === null) {
            throw new \InvalidArgumentException("Custom field filter [{$field}] cannot use bare null; use ['is_null'] or ['is_not_null'].");
        }

        if (! $hasExplicitValue) {
            if (in_array($operator, ['is_null', 'is_not_null'], true)) {
                return [(string) $operator, null];
            }

            return ['=', $operator];
        }

        if ($operator === null) {
            throw new \InvalidArgumentException("Custom field filter [{$field}] must include an operator.");
        }

        return [(string) $operator, $value];
    }

    public function validateCustomFields(array $data): void
    {
        $registry = app(CustomFieldTypeRegistry::class);

        foreach ($this->getCustomFieldDefinitions() as $definition) {
            $value = $data[$definition->field_name] ?? null;

            try {
                $registry->get($definition->field_type)->validate($value, $definition);
            } catch (\InvalidArgumentException $exception) {
                throw ValidationException::withMessages([
                    "custom.{$definition->field_name}" => [$exception->getMessage()],
                ]);
            }
        }
    }
}
