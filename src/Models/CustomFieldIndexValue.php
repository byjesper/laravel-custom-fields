<?php

namespace Yezper\LaravelCustomFields\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomFieldIndexValue extends Model
{
    use HasFactory;
    use HasUuids;

    protected $guarded = [];

    public function getTable(): string
    {
        return config('custom-fields.tables.index_values', 'custom_field_index_values');
    }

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

    public function definition(): BelongsTo
    {
        return $this->belongsTo(config('custom-fields.models.definition'), 'definition_id');
    }

    #[Scope]
    public function active(Builder $query): Builder
    {
        return $query->whereNull('valid_to');
    }

    #[Scope]
    public function forEntity(Builder $query, string $entityType, string $entityId): Builder
    {
        return $query
            ->where('entity_type', $entityType)
            ->where('entity_id', $entityId);
    }
}
