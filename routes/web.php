<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\QuadroController;
use App\Models\Quadro;
use Illuminate\Support\Str;
use Inertia\Inertia;


Route::get('/', function () {
    $codigo = Str::random(6); // Gera algo como: v8N2pX
    Quadro::create(['codigo' => $codigo]);
    return redirect("/q/{$codigo}");
});


Route::get('/q/{codigo}', function ($codigo) {
    Quadro::where('codigo', $codigo)->firstOrFail(); // Verifica se o link é válido
    return Inertia::render('QuadroComponent');
});

Route::middleware('throttle:64,1')->group(function () {
    Route::get('/quadro/{codigo}/dados', [QuadroController::class, 'index'])->name('index');
    Route::post('/quadro/{codigo}/node', [QuadroController::class, 'storeNode'])->name('storeNode');
    Route::post('/quadro/{codigo}/edge', [QuadroController::class, 'storeEdge'])->name('storeEdge');
    Route::post('/quadro/{codigo}/desenho', [QuadroController::class, 'storeDesenho']);
    Route::post('/quadro/{codigo}/limpar', [QuadroController::class, 'limparQuadro'])->name('limparQuadro');

    Route::put('/quadro/node/{id}', [QuadroController::class, 'updateNode'])->name('updateNode');
    Route::delete('/quadro/node/{id}', [QuadroController::class, 'destroyNode'])->name('destroyNode');
    Route::delete('/quadro/edge/{id}', [QuadroController::class, 'destroyEdge'])->name('destroyEdge');
    Route::delete('/quadro/desenho/{id}', [QuadroController::class, 'destroyDesenho']);
});
