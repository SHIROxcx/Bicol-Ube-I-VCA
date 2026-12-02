<?php

use App\Http\Controllers\ActorController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MapController;
use App\Http\Controllers\OverviewController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\SyncController;
use App\Livewire\Constraints;
use App\Livewire\Costing;
use App\Livewire\Masterlist;
use Illuminate\Support\Facades\Route;

require __DIR__.'/auth.php';

Route::middleware('auth')->group(function () {
    // The dashboard is a replica of the prototype. The older per-module pages stay reachable by address.
    Route::get('/', DashboardController::class)->name('overview');
    Route::get('/export/snapshot', [DashboardController::class, 'export'])->middleware('can:data.export')->name('export.snapshot');
    Route::post('/dashboard/scores', [DashboardController::class, 'score'])->middleware('can:constraints.score')->name('dashboard.score');
    Route::post('/dashboard/scenarios', [DashboardController::class, 'scenario'])->middleware('can:scenarios.save')->name('dashboard.scenario');
    Route::get('/overview', OverviewController::class)->name('overview.classic');
    Route::get('/sections', [PageController::class, 'sections'])->name('sections');
    Route::get('/product-forms', [PageController::class, 'productForms'])->name('product-forms');
    Route::livewire('/costing', Costing::class)->name('costing');
    Route::livewire('/masterlist', Masterlist::class)->name('masterlist');
    Route::get('/masterlist/export', [ActorController::class, 'export'])->middleware('can:data.export')->name('masterlist.export');
    Route::get('/profiles', [ActorController::class, 'index'])->name('profiles');
    Route::get('/actors/{actor}', [ActorController::class, 'show'])->name('actors.show');
    Route::post('/actors/{actor}/verify', [ActorController::class, 'verify'])->middleware('can:kii.verify')->name('actors.verify');
    Route::delete('/actors/{actor}/verify', [ActorController::class, 'revoke'])->middleware('can:users.manage')->name('actors.revoke');
    Route::livewire('/constraints', Constraints::class)->name('constraints');
    Route::get('/vision', [PageController::class, 'vision'])->name('vision');
    Route::get('/references', [PageController::class, 'references'])->name('references');
    Route::get('/calendar', [PageController::class, 'calendar'])->name('calendar');
    Route::post('/sync', SyncController::class)->middleware(['can:sync.run', 'throttle:6,1'])->name('sync');

    Route::prefix('map')->controller(MapController::class)->group(function () {
        Route::get('/', 'index')->name('map');
        Route::get('actors.geojson', 'actors')->name('map.actors');
        Route::get('clusters.geojson', 'clusters')->name('map.clusters');
        Route::get('flows.geojson', 'flows')->name('map.flows');
        Route::get('boundaries.geojson', 'boundaries')->name('map.boundaries');
        Route::get('hazards/{layer}.geojson', 'hazard')->name('map.hazard');
        Route::get('hazards/{layer}/actors', 'actorsInside')->name('map.hazard.actors');
        Route::post('hazards', 'store')->middleware('can:maps.upload')->name('map.hazard.store');
        Route::delete('hazards/{layer}', 'destroy')->middleware('can:maps.upload')->name('map.hazard.destroy');
    });

    Route::prefix('admin')->controller(AdminController::class)->group(function () {
        Route::get('sync', 'sync')->middleware('can:sync.errors')->name('admin.sync');
        Route::get('audit', 'audit')->middleware('can:audit.view')->name('admin.audit');

        Route::middleware('can:users.manage')->group(function () {
            Route::get('users', 'users')->name('admin.users');
            Route::post('users', 'storeUser')->name('admin.users.store');
            Route::patch('users/{user}', 'updateUser')->name('admin.users.update');
            Route::post('users/{user}/passcode', 'resetPasscode')->name('admin.users.passcode');
            Route::patch('offices/{office}', 'updateOffice')->name('admin.offices.update');
        });
    });
});
