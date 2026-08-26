<?php

namespace App\Infrastructure\Pip;

use Illuminate\Support\Facades\Http;

final class PipReadClient
{
    /**
     * @return array<string, mixed>
     */
    public function property(string $id): array
    {
        $base = rtrim((string) config('services.pip.base_url'), '/');
        $response = Http::withToken((string) config('services.pip.token'))
            ->timeout(30)
            ->get($base.'/api/v1/properties/'.$id)
            ->throw();

        /** @var array{data: array<string, mixed>} $body */
        $body = $response->json();

        return $body['data'];
    }
}
