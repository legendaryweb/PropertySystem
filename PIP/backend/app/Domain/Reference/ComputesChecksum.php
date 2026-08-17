<?php

namespace App\Domain\Reference;

/**
 * Provides `referenceChecksum()` for any `ChecksumSource`.
 */
trait ComputesChecksum
{
    public function referenceChecksum(): string
    {
        return Checksum::for($this->checksumFields());
    }
}
