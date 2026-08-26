<?php

namespace App\Domain\Documents;

final readonly class StatementProposal
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public string $entity,
        public array $payload,
        public string $wording,
    ) {}
}
