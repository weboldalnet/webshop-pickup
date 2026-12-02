<?php

use Illuminate\Support\Facades\Route;
use Weboldalnet\WebshopPickup\Http\Controllers\Admin\PickupCalendarController;
use Weboldalnet\WebshopPickup\Http\Controllers\Admin\PickupItemSettingsController;
use Weboldalnet\WebshopPickup\Http\Controllers\Admin\PickupLocationController;
use Weboldalnet\WebshopPickup\Http\Controllers\Admin\PickupProductionController;
use Weboldalnet\WebshopPickup\Http\Controllers\Admin\PickupSettingsController;
use Weboldalnet\WebshopPickup\Http\Controllers\Site\PickupAvailabilityController;

/*
 * webshop-pickup útvonalai (2026-11-27).
 * - Site: a pénztár naptárának és idősávjainak JSON-ja a vásárló kosarához (munkamenet kell: web + site_share).
 * - Admin: /webshop/pickup/* — a core a /webshop/* címeket a Webshop joghoz köti.
 */
Route::middleware('web')->group(function () {
    Route::domain(getSiteDomain())
        ->middleware('site_share')
        ->prefix('webshop-pickup')
        ->name('site.webshop-pickup.')
        ->group(function () {
            Route::get('/calendar', [PickupAvailabilityController::class, 'calendar'])->middleware('throttle:120,1')->name('calendar');
            Route::get('/slots', [PickupAvailabilityController::class, 'slots'])->middleware('throttle:120,1')->name('slots');
        });

    Route::domain(getAdminDomain())
        ->middleware(['admin_share', 'auth:admin'])
        ->prefix('webshop/pickup')
        ->name('admin.webshop.pickup.')
        ->group(function () {
            Route::get('/settings', [PickupSettingsController::class, 'index'])->name('settings.index');
            Route::post('/settings', [PickupSettingsController::class, 'store'])->name('settings.store');

            Route::get('/locations', [PickupLocationController::class, 'index'])->name('locations.index');
            Route::get('/locations/create', [PickupLocationController::class, 'create'])->name('locations.create');
            Route::post('/locations', [PickupLocationController::class, 'store'])->name('locations.store');
            Route::get('/locations/{location}/edit', [PickupLocationController::class, 'edit'])->name('locations.edit');
            Route::put('/locations/{location}', [PickupLocationController::class, 'update'])->name('locations.update');
            Route::delete('/locations/{location}', [PickupLocationController::class, 'destroy'])->name('locations.destroy');

            Route::get('/calendar', [PickupCalendarController::class, 'index'])->name('calendar.index');
            Route::post('/calendar/days', [PickupCalendarController::class, 'storeDay'])->name('calendar.days.store');
            Route::delete('/calendar/days/{day}', [PickupCalendarController::class, 'destroyDay'])->name('calendar.days.destroy');

            Route::get('/production', [PickupProductionController::class, 'index'])->name('production.index');
            Route::get('/reservations/{reservation}/edit', [PickupProductionController::class, 'edit'])->name('reservations.edit');
            Route::put('/reservations/{reservation}', [PickupProductionController::class, 'update'])->name('reservations.update');

            Route::get('/items', [PickupItemSettingsController::class, 'index'])->name('items.index');
            Route::post('/items', [PickupItemSettingsController::class, 'store'])->name('items.store');
        });
});
