<?php

namespace App\Domain\Reference;

/**
 * An entity whose material fields feed a cross-system reference checksum
 * (deliverable E §4.1). The owning system declares which fields are material,
 * so cosmetic edits (marketing copy, internal flags, timestamps) never churn
 * the checksum while a material edit always does.
 */
interface ChecksumSource
{
    /**
     * The material fields and their current values, keyed by name.
     *
     * @return array<string, mixed>
     */
    public function checksumFields(): array;
}
