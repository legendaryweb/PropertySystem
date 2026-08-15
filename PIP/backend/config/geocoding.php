<?php

return [
    // Only a Null driver exists today. A real geocoder (e.g. 'nominatim') plugs
    // in here alongside App\Contracts\GeocoderInterface when a provider is chosen.
    'driver' => env('GEOCODING_DRIVER', 'null'),
];
