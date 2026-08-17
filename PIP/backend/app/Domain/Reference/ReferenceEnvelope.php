<?php

namespace App\Domain\Reference;

/**
 * The canonical cross-system reference shape (deliverable E §4). Consumers
 * store it whole; `checksum` is what lets them detect that the source changed
 * materially, and `display` is a render-only cache that is never authoritative.
 *
 * Fields are immutable, so a stored envelope cannot be mutated in place — the
 * consumer replaces it with a freshly read one and compares checksums.
 */
final readonly class ReferenceEnvelope
{
    public const SYSTEM_PIP = 'pip';

    public const SYSTEM_PMD = 'pmd';

    public const SYSTEM_TAX = 'tax';

    public const SYSTEM_REGISTRY = 'registry';

    /**
     * @param  int|string  $id  the owning system's primary key
     * @param  array<string, mixed>  $display  cached render values, never authoritative
     */
    public function __construct(
        public string $system,
        public string $entity,
        public int|string $id,
        public string $checksum,
        public string $asOf,
        public ?string $uid = null,
        public ?string $propertyUid = null,
        public array $display = [],
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'system' => $this->system,
            'entity' => $this->entity,
            'id' => $this->id,
            'uid' => $this->uid,
            'property_uid' => $this->propertyUid,
            'as_of' => $this->asOf,
            'checksum' => $this->checksum,
            'display' => $this->display,
        ];
    }

    /**
     * True when the referenced source changed materially since `$other` was
     * stored (E §4.1). Consumers flag the reference for review and never
     * silently follow a change into a confirmed figure.
     */
    public function changed(self $other): bool
    {
        return $this->checksum !== $other->checksum;
    }
}
