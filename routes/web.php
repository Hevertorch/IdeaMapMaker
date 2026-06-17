<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\QuadroController;
use inertia\Inertia;

//Route::get('/', 'Inicio')->name('home');
Route::get('/quadro/dados', [QuadroController::class, 'index'])->name('index');
Route::post('/quadro/node', [QuadroController::class, 'storeNode'])->name('storeNode');
Route::put('/quadro/node/{id}', [QuadroController::class, 'updateNode'])->name('updateNode');
Route::post('/quadro/edge', [QuadroController::class, 'storeEdge'])->name('storeEdge');
Route::delete('/quadro/node/{id}', [QuadroController::class, 'destroyNode'])->name('destroyNode');

Route::get('/quadro', function () {
    return Inertia::render('QuadroComponent');
});

Route::post('/quadro/node', [QuadroController::class, 'storeNode']);