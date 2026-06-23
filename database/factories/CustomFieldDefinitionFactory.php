<?php

namespace ByJesper\LaravelCustomFields\Database\Factories;

use ByJesper\LaravelCustomFields\Models\CustomFieldDefinition;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CustomFieldDefinition>
 */
class CustomFieldDefinitionFactory extends Factory
{
    protected $model = CustomFieldDefinition::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'entity_type' => $this->defaultEntityType(),
            'field_name' => fake()->unique()->regexify('[a-z][a-z0-9_]{11}'),
            'field_label' => ['en' => fake()->words(2, true)],
            'field_type' => 'string',
            'config' => [],
            'validation_rules' => [],
            'conditional_visibility' => null,
            'default_value' => null,
            'group_level_1' => null,
            'group_level_2' => null,
            'sort_order' => 0,
            'is_active' => true,
        ];
    }

    private function defaultEntityType(): string
    {
        $entityType = config('custom-fields.entities.enabled.0');

        return is_string($entityType) && $entityType !== '' ? $entityType : 'test_entity';
    }
}
