<?php

use ByJesper\LaravelCustomFields\Http\Controllers\CustomFieldDefinitionController;
use ByJesper\LaravelCustomFields\Http\Controllers\CustomFieldValueController;
use Illuminate\Support\Facades\Route;

Route::apiResource('definitions', CustomFieldDefinitionController::class);
Route::put('entities/{entityType}/{entityId}/values', CustomFieldValueController::class)->name('values.update');
