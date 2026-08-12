<?php

namespace App\Contracts;

interface IngestionHandlerInterface
{
    public function supports(string $type): bool;

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function handle(array $payload, int $userId): array;
}
