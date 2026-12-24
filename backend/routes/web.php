<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

// En production, l'interface compilée est dans public/ : toute adresse inconnue lui revient.
Route::fallback(function () {
    $interface = public_path('index.html');

    return is_file($interface)
        ? response()->file($interface, ['Content-Type' => 'text/html; charset=UTF-8', 'Cache-Control' => 'no-cache'])
        : response()->json(['application' => 'API Gestion RH', 'status' => 'ok']);
});
