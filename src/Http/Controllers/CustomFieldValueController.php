<?php

namespace ByJesper\LaravelCustomFields\Http\Controllers;

use ByJesper\LaravelCustomFields\Http\Requests\UpdateCustomFieldsRequest;
use ByJesper\LaravelCustomFields\Services\CustomFieldSyncService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

class CustomFieldValueController extends Controller
{
    use AuthorizesRequests;

    public function __invoke(UpdateCustomFieldsRequest $request, string $entityType, string $entityId): JsonResponse
    {
        $modelClass = config("custom-fields.entities.models.{$entityType}");

        abort_if($modelClass === null, 404);

        $record = $modelClass::query()->findOrFail($entityId);
        $this->authorize('update', $record);

        $customFields = $request->validated('custom_fields');
        $record->validateCustomFields($customFields);
        $record->update([
            config('custom-fields.value_column', 'custom_field_values') => collect($customFields)
                ->map(fn (mixed $value): array => ['value' => $value])
                ->all(),
        ]);

        app(CustomFieldSyncService::class)->syncToIndex($record, $customFields, []);

        return response()->json(['message' => 'Custom fields updated.']);
    }
}
