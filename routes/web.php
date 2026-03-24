<?php

use Illuminate\Support\Facades\Route;
use RatoGuras\MediaLibrary\Http\Controllers\MediaController;

Route::group([
    'prefix' => trim((string) config('media-library.route_prefix', 'media-library'), '/'),
    'middleware' => (array) config('media-library.route_middleware', ['web', 'auth']),
    'as' => 'media-library.',
], function (): void {
    Route::get('/', [MediaController::class, 'index'])->name('index');
    Route::get('/grid', [MediaController::class, 'grid'])->name('grid');
    Route::get('/picker', [MediaController::class, 'picker'])->name('picker');

    Route::post('/upload', [MediaController::class, 'upload'])->name('upload');
    Route::post('/upload-from-url', [MediaController::class, 'uploadFromUrl'])->name('upload-from-url');

    Route::post('/folder', [MediaController::class, 'createFolder'])->name('folder.create');
    Route::delete('/folder/{folder}', [MediaController::class, 'deleteFolder'])->name('folder.delete');

    Route::delete('/bulk/delete-by-collection', [MediaController::class, 'deleteByCollection'])->name('delete-by-collection');

    Route::post('/{id}/move', [MediaController::class, 'move'])->name('move');
    Route::post('/restore/{id}', [MediaController::class, 'restore'])->name('restore');
    Route::patch('/{id}', [MediaController::class, 'update'])->name('update');
    Route::delete('/{id}', [MediaController::class, 'destroy'])->name('destroy');
});
