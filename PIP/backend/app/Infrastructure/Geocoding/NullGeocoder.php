<?php

namespace App\Infrastructure\Geocoding;

use App\Contracts\GeocoderInterface;

/**
 * Default geocoder. Resolves nothing, so local development needs no API key.
 * A real implementation (e.g. Nominatim) plugs in behind the same contract
 * when a provider and key are configured.
 */
class NullGeocoder implements GeocoderInterface
{
    public function geocode(string $address): ?array
    {
        return null;
    }
}
