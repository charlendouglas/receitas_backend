<?php

use App\Http\Controllers\ReceitaController;

Route::post('/gerar-receitas', [ReceitaController::class, 'gerar']);
Route::post('/salvar-receita', [ReceitaController::class, 'salvar']);

