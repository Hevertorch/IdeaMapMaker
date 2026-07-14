<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\QuadroController;
use App\Models\Quadro;
use Illuminate\Support\Str;
use Inertia\Inertia;

// 1. A Rota Principal agora apenas carrega a página inicial
Route::get('/', function () {
    return Inertia::render('HomeComponent');
});

// 2. O Quadro só é criado se receber um POST explícito
Route::post('/quadro/novo', function () {
    $codigo = Str::random(6);
    Quadro::create(['codigo' => $codigo]);
    return redirect("/q/{$codigo}");
})->name('quadro.novo');

// Rota de acesso a um quadro existente
Route::get('/q/{codigo}', function ($codigo) {
    Quadro::where('codigo', $codigo)->firstOrFail();
    return Inertia::render('QuadroComponent');
});

// 3. Aumentamos o limite para 500 requisições por minuto para aguentar várias pessoas/ações rápidas
Route::middleware('throttle:500,1')->group(function () {
    Route::get('/quadro/{codigo}/dados', [QuadroController::class, 'index'])->name('index');
    Route::post('/quadro/{codigo}/node', [QuadroController::class, 'storeNode'])->name('storeNode');
    Route::post('/quadro/{codigo}/edge', [QuadroController::class, 'storeEdge'])->name('storeEdge');
    Route::post('/quadro/{codigo}/desenho', [QuadroController::class, 'storeDesenho']);
    Route::post('/quadro/{codigo}/limpar', [QuadroController::class, 'limparQuadro'])->name('limparQuadro');

    Route::put('/quadro/node/{id}', [QuadroController::class, 'updateNode'])->name('updateNode');
    Route::delete('/quadro/node/{id}', [QuadroController::class, 'destroyNode'])->name('destroyNode');
    Route::delete('/quadro/edge/{id}', [QuadroController::class, 'destroyEdge'])->name('destroyEdge');
    Route::delete('/quadro/desenho/{id}', [QuadroController::class, 'destroyDesenho']);


    // ... suas outras rotas ...
    Route::delete('/quadro/desenho/{id}', [QuadroController::class, 'destroyDesenho']);
    
    // Nova rota para apagar o mapa inteiro:
    Route::delete('/quadro/apagar/{codigo}', [QuadroController::class, 'destroyQuadro']);

});