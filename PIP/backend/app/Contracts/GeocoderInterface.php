<?php

namespace App\Contracts;

interface GeocoderInterface
{
    /**
     * Resolve a human-readable address to a coordinate pair.
     *
     * @return array{latitude: float, longitude: float}|null null when the
     *                                                       address cannot be resolved, or when geocoding is unavailable.
     */
    public function geocode(string $address): ?array;
}
