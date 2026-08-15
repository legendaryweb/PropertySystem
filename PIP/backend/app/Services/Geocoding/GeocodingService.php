<?php

namespace App\Services\Geocoding;

use App\Contracts\GeocoderInterface;

class GeocodingService
{
    public function __construct(
        private GeocoderInterface $geocoder,
    ) {}

    /**
     * Decide the coordinates to persist for a property.
     *
     * Any caller-supplied coordinate is authoritative — the geocoder is only
     * consulted when neither latitude nor longitude is present. This keeps a
     * Null geocoder a true no-op and avoids clobbering real coordinates.
     *
     * @return array{latitude: ?float, longitude: ?float}
     */
    public function coordinates(?string $address, mixed $latitude, mixed $longitude): array
    {
        if ($latitude !== null || $longitude !== null) {
            return [
                'latitude' => $latitude === null ? null : (float) $latitude,
                'longitude' => $longitude === null ? null : (float) $longitude,
            ];
        }

        if ($address === null || trim($address) === '') {
            return ['latitude' => null, 'longitude' => null];
        }

        $point = $this->geocoder->geocode($address);

        if ($point === null) {
            return ['latitude' => null, 'longitude' => null];
        }

        return [
            'latitude' => (float) $point['latitude'],
            'longitude' => (float) $point['longitude'],
        ];
    }
}
