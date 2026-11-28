<?php

namespace ByJesper\LaravelCustomFields\Models;

use ByJesper\LaravelCustomFields\Database\Factories\CustomFieldIndexValueFactory;
use ByJesper\LaravelCustomFields\Scopes\ContextScope;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string|null $tenant_id
 * @property string|null $team_id
 * @property string $definition_id
 * @property string $entity_type
 * @property string $entity_id
 * @property string|null $value_string
 * @property int|null $value_integer
 * @property float|null $value_decimal
 * @property bool|null $value_boolean
 * @property string|null $value_date
 * @property string|null $value_datetime
 * @property string|null $value_time
 * @property string|null $value_uuid
 * @property string|null $value_text
 * @property array<mixed>|null $value_json
 * @property CarbonInterface $valid_from
 * @property CarbonInterface|null $valid_to
 * @property CarbonInterface $created_at
 * @property CarbonInterface $updated_at
 */
#[Unguarded]
class CustomFieldIndexValue extends Model
{
    /** @use HasFactory<CustomFieldIndexValueFactory> */
    use HasFactory;

    use HasUuids;

    #[\Override]
    protected static function booted(): void
    {
        // Values are resolved per query; this only skips registration for single-context installs.
        if (ContextScope::enabled()) {
            static::addGlobalScope(new ContextScope);
        }
    }

    /** @return Factory<self> */
    protected static function newFactory(): Factory
    {
        return CustomFieldIndexValueFactory::new();
    }

    #[\Override]
    public function getTable(): string
    {
        return config('custom-fields.tables.index_values', 'custom_field_index_values');
    }

    #[\Override]
    protected function casts(): array
    {
        $scale = config('custom-fields.decimal.scale', 4);

        return [
            'value_boolean' => 'boolean',
            'value_decimal' => "decimal:{$scale}",
            'value_date' => 'date',
            'value_datetime' => 'datetime',
            'value_json' => 'array',
            'valid_from' => 'datetime',
            'valid_to' => 'datetime',
        ];
    }

    /** @return BelongsTo<CustomFieldDefinition, $this> */
    public function definition(): BelongsTo
    {
        $definitionClass = config('custom-fields.models.definition');

        if (! is_string($definitionClass) || ! is_a($definitionClass, CustomFieldDefinition::class, true)) {
            $definitionClass = CustomFieldDefinition::class;
        }

        return $this->belongsTo($definitionClass, 'definition_id');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    #[Scope]
    public function active(Builder $query): Builder
    {
        return $query->whereNull('valid_to');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    #[Scope]
    public function forEntity(Builder $query, string $entityType, string $entityId): Builder
    {
        return $query
            ->where('entity_type', $entityType)
            ->where('entity_id', $entityId);
    }
}
