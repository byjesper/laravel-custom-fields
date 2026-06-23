<?php

use Illuminate\Support\Facades\Route;
use ByJesper\LaravelCustomFields\Http\Controllers\CustomFieldDefinitionController;
use ByJesper\LaravelCustomFields\Http\Controllers\CustomFieldValueController;

Route::apiResource('definitions', CustomFieldDefinitionController::class);
Route::put('entities/{entityType}/{entityId}/values', CustomFieldValueController::class)->name('values.update');
