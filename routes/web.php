<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use MoonShine\Laravel\Http\Middleware\Authenticate;
use SchilinskiAlexander\MoonShinePos\Http\Controllers\AssetController;
use SchilinskiAlexander\MoonShinePos\Http\Controllers\PosController;

// Kasse unter dem Admin-Präfix, nur für angemeldete MoonShine-Benutzer.
Route::middleware(['web', Authenticate::class])
    ->prefix(trim((string) config('moonshine.prefix', 'admin'), '/').'/'.trim((string) config('moonshine-pos.path', 'kasse'), '/'))
    ->name('moonshine-pos.')
    ->group(static function (): void {
        Route::get('/', [PosController::class, 'index'])->name('index');
        Route::get('assets/{file}', AssetController::class)->where('file', 'pos\.(css|js)')->name('asset');
        Route::post('vorschau', [PosController::class, 'preview'])->middleware('throttle:120,1')->name('preview');
        Route::post('/', [PosController::class, 'store'])->middleware('throttle:30,1')->name('store');
        Route::get('verkauf/{sale}', [PosController::class, 'sale'])->whereNumber('sale')->name('sale');
        Route::post('verkauf/{sale}/senden', [PosController::class, 'resend'])->whereNumber('sale')->middleware('throttle:10,1')->name('resend');
    });
