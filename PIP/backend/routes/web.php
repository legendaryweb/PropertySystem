<?php

use Illuminate\Support\Facades\Route;

// Local API gateway (nginx :8081): send browsers to the Vite SPA.
Route::get('/', function () {
    $frontend = rtrim((string) env('FRONTEND_URL', 'http://localhost:5174'), '/');

    return redirect()->away($frontend);
});
