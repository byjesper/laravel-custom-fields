<?php

namespace Yezper\LaravelCustomFields\Models;

use Database\Factories\CustomFieldDefinitionFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CustomFieldDefinition extends Model
{
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    protected $guarded = [];

    protected static function newFactory(): Factory
    {
        return CustomFieldDefinitionFactory::new();
    }

    public function getTable(): string
    {
        return config('custom-fields.tables.definitions', 'custom_field_definitions');
    }

    protected function casts(): array
    {
        return [
            'field_label' => 'array',
            'config' => 'array',
            'validation_rules' => 'array',
            'conditional_visibility' => 'array',
            'default_value' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function indexValues(): HasMany
    {
        return $this->hasMany(config('custom-fields.models.index_value'), 'definition_id');
    }

    public function getLabel(?string $locale = null): string
    {
        $label = $this->field_label;

        if (is_array($label)) {
            $locale ??= app()->getLocale();

            return $label[$locale] ?? reset($label) ?: $this->field_name;
        }

        return (string) ($label ?: $this->field_name);
    }

    public function getTranslations(string $key): array
    {
        $value = $this->getAttribute($key);

        return is_array($value) ? $value : [];
    }

    public function getTranslation(string $key, string $locale): ?string
    {
        return $this->getTranslations($key)[$locale] ?? null;
    }

    public function getConfigValue(string $key, mixed $default = null): mixed
    {
        return data_get($this->config, $key, $default);
    }

    public function getValidationRule(string $key, mixed $default = null): mixed
    {
        return data_get($this->validation_rules, $key, $default);
    }

    #[Scope]
    public function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    #[Scope]
    public function forEntity(Builder $query, string $entityType): void
    {
        $query->where('entity_type', $entityType);
    }
}
