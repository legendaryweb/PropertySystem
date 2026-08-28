<?php

namespace App\Domain\Knowledge;

/**
 * Provenance rules for machine ingest (roadmap 4.3, D §11.1).
 *
 * Hermes output is evidence plus an unverified fact — never a verified fact
 * and never a direct field write on properties.
 */
final class ServiceIngestPolicy
{
    public const HERMES_EMAIL = 'hermes@service.local';

    public function __construct(
        private readonly ?string $actorEmail,
    ) {}

    public function isHermes(): bool
    {
        return $this->actorEmail === self::HERMES_EMAIL;
    }

    public function evidenceSourceType(SourceType $humanType): SourceType
    {
        return $this->isHermes() ? SourceType::Hermes : $humanType;
    }

    public function mayWritePropertyFields(): bool
    {
        return ! $this->isHermes();
    }
}
