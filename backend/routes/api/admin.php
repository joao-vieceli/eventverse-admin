<?php

use App\Http\Controllers\Api\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Api\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Api\Admin\EventController as AdminEventController;
use App\Http\Controllers\Api\Admin\FinanceController as AdminFinanceController;
use App\Http\Controllers\Api\Admin\PurchaseController as AdminPurchaseController;
use App\Http\Controllers\Api\Admin\RoleController as AdminRoleController;
use App\Http\Controllers\Api\Admin\TicketCheckInController as AdminTicketCheckInController;
use App\Http\Controllers\Api\Admin\UserController as AdminUserController;
use Illuminate\Support\Facades\Route;

/*
| Admin / backoffice (admin.eventverse.com) — contexto "admin"
| Sem registro público; login só admin; tokens "admin-auth".
*/
Route::post('admin/auth/login', [AdminAuthController::class, 'login'])->middleware('throttle:10,1');
Route::post('admin/auth/logout', [AdminAuthController::class, 'logout'])->middleware('auth:sanctum');

Route::middleware(['auth:sanctum', 'admin', 'token-context:admin'])->prefix('admin')->group(function () {
    Route::get('dashboard', [AdminDashboardController::class, 'show']);

    Route::get('events', [AdminEventController::class, 'index']);
    Route::post('events', [AdminEventController::class, 'store']);
    Route::get('events/{event}/manage', [AdminEventController::class, 'manage']);
    Route::get('events/{event}', [AdminEventController::class, 'show']);
    Route::put('events/{event}', [AdminEventController::class, 'update']);
    Route::delete('events/{event}', [AdminEventController::class, 'destroy']);

    Route::get('users', [AdminUserController::class, 'index']);
    Route::get('users/{user}', [AdminUserController::class, 'show']);
    Route::put('users/{user}', [AdminUserController::class, 'update']);
    Route::get('finance/summary', [AdminFinanceController::class, 'summary']);
    Route::get('finance/movements', [AdminFinanceController::class, 'movements']);
    Route::get('finance/export', [AdminFinanceController::class, 'export']);

    Route::get('purchases', [AdminPurchaseController::class, 'index']);
    Route::get('purchases/{purchase}', [AdminPurchaseController::class, 'show']);
    Route::post('purchases/{purchase}/refund', [AdminPurchaseController::class, 'refund']);

    Route::get('tickets/lookup', [AdminTicketCheckInController::class, 'lookup']);
    Route::post('tickets/check-in', [AdminTicketCheckInController::class, 'checkIn']);

    Route::get('roles', [AdminRoleController::class, 'index']);
    Route::post('roles', [AdminRoleController::class, 'store']);
    Route::get('roles/{role}', [AdminRoleController::class, 'show']);
    Route::put('roles/{role}', [AdminRoleController::class, 'update']);
    Route::delete('roles/{role}', [AdminRoleController::class, 'destroy']);
    Route::get('permissions', [AdminRoleController::class, 'permissions']);
});
