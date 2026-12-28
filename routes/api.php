<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\TransacaoController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::get('/teste', function () {
    return response()->json([
        'mensagem' => 'API Economize no Laravel rodando!',
        'status' => 'ok',
    ]);
});

Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });
});
Route::middleware('auth:sanctum')->group(function () {
    Route::prefix('categorias')->group(function () {
        Route::get('/', [CategoriaController::class, 'index']);
        Route::post('/', [CategoriaController::class, 'store']);
        Route::put('/{id}', [CategoriaController::class, 'update'])->whereNumber('id');
        Route::delete('/{id}', [CategoriaController::class, 'destroy'])->whereNumber('id');
    });
    Route::prefix('transacoes')->group(function () {
        Route::get('/', [TransacaoController::class, 'index']);
        Route::post('/', [TransacaoController::class, 'store']);
        Route::put('/{id}', [TransacaoController::class, 'update'])->whereNumber('id');
        Route::delete('/{id}', [TransacaoController::class, 'destroy'])->whereNumber('id');
    });
    Route::prefix('dashboard')->group(function () {
        Route::get('/resumo', [DashboardController::class, 'dashboard']);
    });
});
