<?php

namespace ByJesper\LaravelCustomFields\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use ByJesper\LaravelCustomFields\Models\CustomFieldDefinition;
use ByJesper\LaravelCustomFields\Models\CustomFieldIndexValue;

/**
 * @extends Factory<CustomFieldIndexValue>
 */
class CustomFieldIndexValueFactory extends Factory
{
    protected $model = CustomFieldIndexValue::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'definition_id' => CustomFieldDefinition::factory(),
            'entity_type' => 'test_entity',
            'entity_id' => fake()->uuid(),
            'value_string' => fake()->word(),
            'valid_from' => now(),
            'valid_to' => null,
        ];
    }
}
