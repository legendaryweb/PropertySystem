<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $frontend = rtrim((string) env('FRONTEND_URL', 'http://localhost:5176'), '/');

    return redirect()->away($frontend);
});
