<?php

namespace ByJesper\LaravelCustomFields\Models;

use ByJesper\LaravelCustomFields\Database\Factories\CustomFieldDefinitionFactory;
use ByJesper\LaravelCustomFields\Scopes\ContextScope;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property string $id
 * @property string|null $tenant_id
 * @property string|null $team_id
 * @property string $entity_type
 * @property string $field_name
 * @property array<string, string> $field_label
 * @property string $field_type
 * @property array<string, mixed> $config
 * @property array<string, mixed> $validation_rules
 * @property array<string, mixed>|null $conditional_visibility
 * @property mixed $default_value
 * @property string|null $group_level_1
 * @property string|null $group_level_2
 * @property int $sort_order
 * @property bool $is_active
 * @property CarbonInterface $created_at
 * @property CarbonInterface $updated_at
 * @property CarbonInterface|null $deleted_at
 */
#[Unguarded]
class CustomFieldDefinition extends Model
{
    /** @use HasFactory<CustomFieldDefinitionFactory> */
    use HasFactory;

    use HasUuids;
    use SoftDeletes;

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
        return CustomFieldDefinitionFactory::new();
    }

    #[\Override]
    public function getTable(): string
    {
        return config('custom-fields.tables.definitions', 'custom_field_definitions');
    }

    #[\Override]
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

    /** @return HasMany<CustomFieldIndexValue, $this> */
    public function indexValues(): HasMany
    {
        $indexValueClass = config('custom-fields.models.index_value');

        if (! is_string($indexValueClass) || ! is_a($indexValueClass, CustomFieldIndexValue::class, true)) {
            $indexValueClass = CustomFieldIndexValue::class;
        }

        return $this->hasMany($indexValueClass, 'definition_id');
    }

    public function getLabel(?string $locale = null): string
    {
        $label = $this->field_label;

        $locale ??= app()->getLocale();

        return $label[$locale] ?? reset($label) ?: $this->field_name;
    }

    /** @return array<string, string> */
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

    /** @param  Builder<self>  $query */
    #[Scope]
    public function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /** @param  Builder<self>  $query */
    #[Scope]
    public function forEntity(Builder $query, string $entityType): void
    {
        $query->where('entity_type', $entityType);
    }
}
