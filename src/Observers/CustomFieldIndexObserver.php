<?php

namespace ByJesper\LaravelCustomFields\Observers;

use ByJesper\LaravelCustomFields\Services\CustomFieldSyncService;
use Illuminate\Database\Eloquent\Model;

class CustomFieldIndexObserver
{
    public function saved(Model $model): void
    {
        if (! method_exists($model, 'getCustomFieldValues')) {
            return;
        }

        if (! $model->wasRecentlyCreated && ! $model->wasChanged(config('custom-fields.value_column', 'custom_field_values'))) {
            return;
        }

        app(CustomFieldSyncService::class)->syncToIndex($model);
    }
}
