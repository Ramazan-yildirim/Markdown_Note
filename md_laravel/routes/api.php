<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\KullaniciGirisController;
use App\Http\Controllers\NotController;
use App\Http\Middleware\EnsureUserIdHeader;

// API resource routes with implicit model binding
Route::apiResource('kullanici-giris', KullaniciGirisController::class)
    ->parameters([
        'kullanici-giris' => 'kullaniciGiris', // {kullaniciGiris} -> KullaniciGiris $kullaniciGiris
    ]);

// Notes endpoints require X-User-Id header via middleware
Route::middleware([EnsureUserIdHeader::class])->group(function () {
    Route::apiResource('notlar', NotController::class)
        ->parameters([
            'notlar' => 'not', // {not} -> Not $not
        ]);

    // English alias routes
    Route::apiResource('notes', NotController::class)
        ->parameters([
            'notes' => 'note', // {note} -> Not $not
        ]);
});
