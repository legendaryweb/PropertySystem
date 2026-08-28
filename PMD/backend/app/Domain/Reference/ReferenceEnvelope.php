<?php

namespace App\Domain\Reference;

final readonly class ReferenceEnvelope
{
    public const SYSTEM_PMD = 'pmd';

    /**
     * @param  array<string, mixed>  $display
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

    public function changed(self $other): bool
    {
        return $this->checksum !== $other->checksum;
    }
}
