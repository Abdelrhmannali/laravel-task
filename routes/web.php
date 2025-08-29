<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CategoryController;

Route::get('/', fn() => redirect()->route('categories.view'));

Route::get('/categories', [CategoryController::class, 'view'])->name('categories.view');

// Ajax APIs
Route::get('/api/categories',        [CategoryController::class, 'list']);        // read + search + pagination (يدوي)
Route::get('/api/categories/tree',   [CategoryController::class, 'tree']);        // شجرة
Route::post('/api/categories',       [CategoryController::class, 'store']);       // create
Route::put('/api/categories/{id}',   [CategoryController::class, 'update']);      // update
Route::delete('/api/categories/{id}',[CategoryController::class, 'destroy']);     // delete
Route::delete('/api/categories',     [CategoryController::class, 'destroyMultiple']); // bulk delete
Route::get('/categories/{id}/edit', [CategoryController::class, 'edit'])->name('categories.edit');
Route::get('/categories/create', [CategoryController::class, 'create'])->name('categories.create');
