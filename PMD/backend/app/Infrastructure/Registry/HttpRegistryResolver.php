<?php

namespace App\Infrastructure\Registry;

use App\Domain\Registry\RegistryResolution;
use App\Domain\Registry\RegistryResolver;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

final class HttpRegistryResolver implements RegistryResolver
{
    public function resolve(array $claims): RegistryResolution
    {
        $base = rtrim((string) config('services.registry.base_url'), '/');
        if ($base === '') {
            return new RegistryResolution((string) Str::uuid(), true);
        }

        $response = Http::withToken((string) config('services.pip.token'))
            ->timeout(30)
            ->post($base.'/registry/resolve', $claims)
            ->throw();

        /** @var array{property_uid: string, minted?: bool} $body */
        $body = $response->json();

        return new RegistryResolution($body['property_uid'], (bool) ($body['minted'] ?? false));
    }
}
