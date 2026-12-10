<?php

use Illuminate\Support\Facades\Route;

// Point d'entrée des routes API (les endpoints métier seront ajoutés en phase 2).
Route::get('/health', fn () => response()->json(['status' => 'ok']));
