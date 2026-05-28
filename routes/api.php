<?php

use Illuminate\Support\Facades\Route;
use Yezper\LaravelCustomFields\Http\Controllers\CustomFieldDefinitionController;
use Yezper\LaravelCustomFields\Http\Controllers\CustomFieldValueController;

Route::apiResource('definitions', CustomFieldDefinitionController::class);
Route::put('entities/{entityType}/{entityId}/values', CustomFieldValueController::class)->name('values.update');
