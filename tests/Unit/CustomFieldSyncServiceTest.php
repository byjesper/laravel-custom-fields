<?php

use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Yezper\LaravelCustomFields\Services\CustomFieldSyncService;

it('accepts mutable or immutable framework dates when syncing index rows', function (): void {
    $service = new ReflectionClass(CustomFieldSyncService::class);
    $expireActiveRowType = $service->getMethod('expireActiveRow')->getParameters()[2]->getType()?->getName();
    $insertNewRowType = $service->getMethod('insertNewRow')->getParameters()[4]->getType()?->getName();

    expect($expireActiveRowType)
        ->toBe(CarbonInterface::class)
        ->and($insertNewRowType)
        ->toBe(CarbonInterface::class)
        ->and(is_a(Carbon::class, $expireActiveRowType, true))
        ->toBeTrue()
        ->and(is_a(CarbonImmutable::class, $expireActiveRowType, true))
        ->toBeTrue()
        ->and(is_a(Carbon::class, $insertNewRowType, true))
        ->toBeTrue()
        ->and(is_a(CarbonImmutable::class, $insertNewRowType, true))
        ->toBeTrue();
});
