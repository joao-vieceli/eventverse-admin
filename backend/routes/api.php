<?php

use App\Http\Controllers\Api\AuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Usuário autenticado
|--------------------------------------------------------------------------
*/
Route::get('/user', function (Request $request) {
    return response()->json($request->user()->toAuthArray());
})->middleware('auth:sanctum');

/*
|--------------------------------------------------------------------------
| Auth (público, com rate limit)
|--------------------------------------------------------------------------
*/
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:6,1');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');

/*
|--------------------------------------------------------------------------
| Admin (backoffice). A loja saiu deste repositório — ver docs/ADR-002.
|--------------------------------------------------------------------------
*/
require __DIR__.'/api/admin.php';
