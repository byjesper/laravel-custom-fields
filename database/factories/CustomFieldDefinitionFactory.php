<?php

namespace Yezper\LaravelCustomFields\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Yezper\LaravelCustomFields\Models\CustomFieldDefinition;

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
            'entity_type' => 'test_entity',
            'field_name' => fake()->unique()->slug(2, '_'),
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
}
