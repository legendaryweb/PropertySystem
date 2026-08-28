<?php

namespace App\Domain\Assumptions;

use DateTimeImmutable;

final class MissingAssumptionException extends \RuntimeException
{
    public function __construct(AssumptionKey $key, string $entityId, DateTimeImmutable $asAt)
    {
        parent::__construct(
            "No assumption '{$key->value}' resolves for entity {$entityId} on ".$asAt->format('Y-m-d').'.',
        );
    }
}
