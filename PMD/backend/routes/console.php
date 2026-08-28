<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment('Maths decides; AI explains.');
})->purpose('Display an inspiring quote');
