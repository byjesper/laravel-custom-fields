<?php

namespace Yezper\LaravelCustomFields\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Yezper\LaravelCustomFields\Scopes\ContextScope;
use Yezper\LaravelCustomFields\Services\CustomFieldSyncService;

#[Description('Rebuild custom field index rows from model custom field value columns.')]
#[Signature('custom-fields:rebuild-index {--entity-type=}')]
class RebuildIndexCommand extends Command
{
    public function handle(): int
    {
        $entityType = $this->option('entity-type');
        $models = config('custom-fields.entities.models', []);
        $valueColumn = config('custom-fields.value_column', 'custom_field_values');
        $indexValueClass = config('custom-fields.models.index_value');

        if ($entityType !== null) {
            $models = array_intersect_key($models, [$entityType => true]);
        }

        $indexValueClass::withoutGlobalScope(ContextScope::class)->delete();

        foreach ($models as $type => $modelClass) {
            $this->components->task("Rebuilding {$type}", function () use ($modelClass, $valueColumn): void {
                $modelClass::query()
                    ->whereNotNull($valueColumn)
                    ->lazyById()
                    ->each(function ($model): void {
                        $values = collect($model->getCustomFieldValues())
                            ->map(fn (mixed $wrapper): mixed => is_array($wrapper) ? ($wrapper['value'] ?? null) : $wrapper)
                            ->all();

                        app(CustomFieldSyncService::class)->syncToIndex($model, $values, []);
                    });
            });
        }

        return self::SUCCESS;
    }
}
