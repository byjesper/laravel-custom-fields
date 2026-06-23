<?php

namespace ByJesper\LaravelCustomFields\Http\Controllers;

use ByJesper\LaravelCustomFields\Http\Requests\StoreCustomFieldDefinitionRequest;
use ByJesper\LaravelCustomFields\Http\Requests\UpdateCustomFieldDefinitionRequest;
use ByJesper\LaravelCustomFields\Http\Resources\CustomFieldDefinitionResource;
use ByJesper\LaravelCustomFields\Services\ContextResolver;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;

class CustomFieldDefinitionController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): AnonymousResourceCollection
    {
        $definitionClass = config('custom-fields.models.definition');
        $this->authorize('viewAny', $definitionClass);

        $query = $definitionClass::query();

        if ($request->filled('entity_type')) {
            $query->where('entity_type', $request->string('entity_type'));
        }

        return CustomFieldDefinitionResource::collection($query->paginate($request->integer('per_page', 15)));
    }

    public function store(StoreCustomFieldDefinitionRequest $request): CustomFieldDefinitionResource
    {
        $definitionClass = config('custom-fields.models.definition');
        $this->authorize('create', $definitionClass);

        $definition = $definitionClass::create(array_merge(
            app(ContextResolver::class)->current()->attributes(),
            $request->validated(),
        ));

        return new CustomFieldDefinitionResource($definition);
    }

    public function show(string $definition): CustomFieldDefinitionResource
    {
        $record = config('custom-fields.models.definition')::query()->findOrFail($definition);
        $this->authorize('view', $record);

        return new CustomFieldDefinitionResource($record);
    }

    public function update(UpdateCustomFieldDefinitionRequest $request, string $definition): CustomFieldDefinitionResource
    {
        $record = config('custom-fields.models.definition')::query()->findOrFail($definition);
        $this->authorize('update', $record);
        $record->update($request->validated());

        return new CustomFieldDefinitionResource($record->fresh());
    }

    public function destroy(string $definition): JsonResponse
    {
        $record = config('custom-fields.models.definition')::query()->findOrFail($definition);
        $this->authorize('delete', $record);
        $record->delete();

        return response()->json(['message' => 'Custom field definition deleted.']);
    }
}
