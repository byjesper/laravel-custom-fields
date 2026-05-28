<?php

namespace Yezper\LaravelCustomFields\Concerns;

use Illuminate\Validation\ValidationException;
use RuntimeException;
use Yezper\LaravelCustomFields\Models\CustomFieldDefinition;
use Yezper\LaravelCustomFields\Services\CustomFieldTypeRegistry;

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
