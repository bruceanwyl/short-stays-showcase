<?php

use App\Http\Controllers as Staff;
use Illuminate\Support\Facades\Route;

Route::post('login', [Staff\SessionController::class, 'login'])->middleware('throttle:15,1');
Route::middleware('auth:sanctum')->prefix('admin')->group(function () {
    Route::get('me', [Staff\SessionController::class, 'me']);
    Route::post('logout', [Staff\SessionController::class, 'logout']);
    Route::prefix('properties/{property:slug}')->middleware('can:view,property')->group(function () {
        Route::get('/overview', [Staff\DashboardController::class, 'overview']);
        Route::patch('/pools/{id}', [Staff\InventoryController::class, 'updatePool']);
        Route::delete('/pools/{id}', [Staff\InventoryController::class, 'deletePool']);
        Route::post('/rooms', [Staff\CatalogueController::class, 'createRoom']);
        Route::post('/pools', [Staff\InventoryController::class, 'createPool']);
        Route::patch('/rooms/{id}/details', [Staff\CatalogueController::class, 'roomDetails']);
        Route::delete('/rooms/{id}', [Staff\CatalogueController::class, 'deleteRoom']);
        Route::patch('/rooms/{id}/publication', [Staff\CatalogueController::class, 'publication']);
        Route::get('/rooms/{id}/calendar', [Staff\CatalogueController::class, 'roomCalendar']);
        Route::post('/rate-plans', [Staff\PlansController::class, 'createPlan']);
        Route::patch('/rooms/{id}', [Staff\CatalogueController::class, 'updateRoom']);
        Route::patch('/rate-plans/{id}', [Staff\PlansController::class, 'updatePlan']);
        Route::patch('/rooms/{id}/pricing', [Staff\CatalogueController::class, 'updatePricing']);
        Route::post('/maintenance', [Staff\InventoryController::class, 'createClosure']);
        Route::patch('/maintenance/{id}', [Staff\InventoryController::class, 'updateClosure']);
        Route::delete('/maintenance/{id}', [Staff\InventoryController::class, 'deleteClosure']);
        Route::get('/rooms/{id}/timeline', [Staff\CatalogueController::class, 'timeline']);
        Route::post('/policies', [Staff\TermsController::class, 'createPolicy']);
        Route::patch('/policies/{id}', [Staff\TermsController::class, 'updatePolicy']);
        Route::post('/policy-preview', [Staff\TermsController::class, 'preview']);
        Route::get('/reservations/inventory-schedule', [Staff\ReservationsController::class, 'inventorySchedule']);
        Route::get('/reservations/schedule', [Staff\ReservationsController::class, 'schedule']);
        Route::post('/reservations/{id}/cancel', [Staff\ReservationsController::class, 'cancelReservation']);
        Route::get('/users', [Staff\StaffController::class, 'members']);
        Route::patch('/users/{id}', [Staff\StaffController::class, 'assignRole']);
    });
});
Route::prefix('properties/{property:slug}')->group(function () {
    Route::get('/rooms', [Staff\StorefrontController::class, 'listings']);
    Route::get('/calendar', [Staff\StorefrontController::class, 'calendar']);
    Route::get('/quote', [Staff\StorefrontController::class, 'quote']);
    Route::post('/holds', [Staff\StorefrontController::class, 'hold'])->middleware('throttle:60,1');
    Route::get('/reservation', [Staff\StorefrontController::class, 'reservation']);
    Route::post('/reservation/confirm', [Staff\StorefrontController::class, 'confirm']);
    Route::post('/reservation/cancel', [Staff\StorefrontController::class, 'cancel']);
});
