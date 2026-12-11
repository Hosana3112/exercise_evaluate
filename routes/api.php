<?php

use App\Http\Controllers\Api\ArticleController;
use App\Http\Controllers\Api\SellerController;
use App\Http\Controllers\Api\StockController;
use App\Http\Controllers\Api\StockOperationController;
use App\Http\Controllers\Api\StoreController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok']));

// Magasins
Route::apiResource('stores', StoreController::class);

// Vendeurs
Route::apiResource('sellers', SellerController::class)->except(['destroy']);
Route::patch('sellers/{seller}/activate', [SellerController::class, 'activate'])->name('sellers.activate');
Route::patch('sellers/{seller}/deactivate', [SellerController::class, 'deactivate'])->name('sellers.deactivate');

// Articles
Route::apiResource('articles', ArticleController::class);

// Stocks et alertes de stock bas
Route::get('stocks', [StockController::class, 'index'])->name('stocks.index');
Route::get('stocks/low-stock', [StockController::class, 'lowStock'])->name('stocks.low-stock');
Route::get('stores/{store}/stocks', [StockController::class, 'byStore'])->name('stores.stocks.index');
Route::get('stores/{store}/articles/{article}/stock', [StockController::class, 'showForStoreAndArticle'])->name('stores.articles.stock');
Route::get('articles/{article}/stocks', [StockController::class, 'byArticle'])->name('articles.stocks.index');

// Opérations et historique des mouvements
Route::post('stock-operations/supply', [StockOperationController::class, 'supply'])->name('stock-operations.supply');
Route::post('stock-operations/sale', [StockOperationController::class, 'sale'])->name('stock-operations.sale');
Route::post('stock-operations/transfer', [StockOperationController::class, 'transfer'])->name('stock-operations.transfer');
Route::get('stock-operations', [StockOperationController::class, 'index'])->name('stock-operations.index');
Route::get('stock-operations/{stockOperation}', [StockOperationController::class, 'show'])->name('stock-operations.show');

Route::get('stock-movements', [StockOperationController::class, 'movements'])->name('stock-movements.index');
Route::get('stores/{store}/articles/{article}/movements', [StockOperationController::class, 'storeArticleHistory'])->name('stores.articles.movements');
