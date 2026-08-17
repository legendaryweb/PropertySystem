<?php

use Illuminate\Support\Facades\Route;

// Local API gateway: send browsers to the TAX SPA (lands in a later phase).
Route::get('/', function () {
    $frontend = rtrim((string) env('FRONTEND_URL', 'http://localhost:5175'), '/');

    return redirect()->away($frontend);
});
