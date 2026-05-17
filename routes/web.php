<?php

use App\Http\Controllers\Tienda\SetActiveShopController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::post('/tienda/context/active-shop', SetActiveShopController::class)
    ->middleware('auth')
    ->name('tienda.context.active-shop');
