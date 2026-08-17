<?php

namespace App\Models\Concerns;

use App\Services\Outbox\OutboxRecorder;

/**
 * Records an append-only outbox event whenever a `ChecksumSource` model changes
 * materially (deliverable D §10.1, E §4.1).
 *
 * The events fire synchronously on the same connection as the domain change, so
 * a caller that wraps the mutation in a `DB::transaction()` gets both writes in
 * one transaction. A cosmetic edit — one that leaves the reference checksum
 * untouched — deliberately records nothing, so consumers are not woken for
 * marketing-copy rewrites.
 *
 * Using models must also `use ComputesChecksum` and implement the two abstract
 * methods below.
 */
trait RecordsOutboxEvents
{
    /**
     * The outbox entity name (E §4 `entity`), e.g. `property` or `deal`.
     */
    abstract protected function outboxEntity(): string;

    /**
     * The entity's cross-system uid, or null when it has none.
     */
    abstract protected function outboxEntityUid(): ?string;

    protected static function bootRecordsOutboxEvents(): void
    {
        static::created(function (self $model): void {
            $model->recordOutbox('created', $model->referenceChecksum());
        });

        static::updated(function (self $model): void {
            // Only a material change is worth an event: compare the checksum of
            // the persisted (original) state against the freshly written one.
            if ($model->referenceChecksum() !== $model->originalReferenceChecksum()) {
                $model->recordOutbox('updated', $model->referenceChecksum());
            }
        });

        static::deleted(function (self $model): void {
            // The source is gone; the checksum is deliberately null (D §10.1).
            $model->recordOutbox('deleted', null);
        });
    }

    private function recordOutbox(string $change, ?string $checksum): void
    {
        app(OutboxRecorder::class)->record(
            entity: $this->outboxEntity(),
            entityId: (int) $this->getKey(),
            entityUid: $this->outboxEntityUid(),
            change: $change,
            checksum: $checksum,
        );
    }

    /**
     * The checksum of the model as it was before this save, rebuilt from the
     * original attributes (which `updated` still exposes — `syncOriginal()` runs
     * only after the event).
     */
    private function originalReferenceChecksum(): string
    {
        $shadow = clone $this;
        $shadow->setRawAttributes($this->getOriginal(), true);

        return $shadow->referenceChecksum();
    }
}
