<?php

namespace ByJesper\LaravelCustomFields\Observers;

use ByJesper\LaravelCustomFields\Services\CustomFieldSyncService;
use Illuminate\Database\Eloquent\Model;

class CustomFieldIndexObserver
{
    public function saving(Model $model): void
    {
        if (! method_exists($model, 'getCustomFieldValues')) {
            return;
        }

        $valueColumn = config('custom-fields.value_column', 'custom_field_values');
        $original = $model->getOriginal($valueColumn);
        $oldValues = is_string($original) ? json_decode($original, true) : ($original ?? []);
        $store = app()->bound('custom_field_old_values') ? app('custom_field_old_values') : [];
        $store[$this->cacheKey($model)] = $oldValues;

        app()->instance('custom_field_old_values', $store);
    }

    public function saved(Model $model): void
    {
        if (! method_exists($model, 'getCustomFieldValues')) {
            return;
        }

        $store = app()->bound('custom_field_old_values') ? app('custom_field_old_values') : [];
        $oldValues = $store[$this->cacheKey($model)] ?? [];
        unset($store[$this->cacheKey($model)]);
        app()->instance('custom_field_old_values', $store);

        $oldFields = $this->extractFieldValues($oldValues);
        $newFields = $this->extractFieldValues($model->getCustomFieldValues());

        $changedFields = [];
        $deletedFields = [];

        foreach ($newFields as $field => $value) {
            if (! array_key_exists($field, $oldFields) || $oldFields[$field] !== $value) {
                $changedFields[$field] = $value;
            }
        }

        foreach ($oldFields as $field => $value) {
            if (! array_key_exists($field, $newFields)) {
                $deletedFields[] = $field;
            }
        }

        if ($changedFields === [] && $deletedFields === []) {
            return;
        }

        app(CustomFieldSyncService::class)->syncToIndex($model, $changedFields, $deletedFields);
    }

    private function cacheKey(Model $model): string
    {
        return $model::class.':'.$model->getKey();
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function extractFieldValues(array $values): array
    {
        $result = [];

        foreach ($values as $field => $wrapper) {
            $result[$field] = is_array($wrapper) ? ($wrapper['value'] ?? null) : $wrapper;
        }

        return $result;
    }
}
