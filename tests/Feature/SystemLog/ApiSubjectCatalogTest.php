<?php

use App\Support\SystemActivitySubjectCatalog;
use Illuminate\Support\Facades\Route;

test('every logged api route prefix is registered in the system log catalog', function () {
    $catalog = SystemActivitySubjectCatalog::api();

    $modules = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($route) => str_starts_with($route->uri(), 'api/v1/')
            && in_array('api.activity.log', $route->gatherMiddleware(), true))
        ->map(fn ($route) => explode('/', $route->uri())[2])
        ->unique()
        ->values();

    expect($modules)->not->toBeEmpty();

    $missing = $modules->reject(fn (string $module) => array_key_exists($module, $catalog))->all();

    expect($missing)->toBe([], 'Modul API belum terdaftar di SystemActivitySubjectCatalog::api(): '.implode(', ', $missing));
});
