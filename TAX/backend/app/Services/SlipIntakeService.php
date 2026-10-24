<?php

namespace App\Services;

use App\Domain\Tax\LineCatalogue;
use App\Domain\Tax\LineProvenance;
use App\Domain\Tax\LineStatus;
use App\Domain\Tax\SlipExtraction;
use App\Domain\Tax\SlipExtractionEngine;
use App\Domain\Tax\SlipGap;
use App\Domain\Tax\SlipItemTreatment;
use App\Domain\Tax\SlipKind;
use App\Domain\Tax\SlipReviewStatus;
use App\Domain\Tax\SlipText;
use App\Models\TaxDocument;
use App\Models\TaxLineItem;
use App\Models\TaxSlipItem;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use PropertySystem\Ocr\DocumentOcr;

final class SlipIntakeService
{
    public function __construct(
        private readonly SlipExtractionEngine $engine,
        private readonly LineCatalogue $catalogue,
        private readonly DocumentOcr $ocr,
    ) {}

    public function extractFromStoredOriginal(TaxDocument $document): SlipExtraction
    {
        $this->guardUnconfirmed($document);
        $disk = Storage::disk('local');
        $bytes = (string) $disk->get($document->storage_path);
        $absolute = $disk->path($document->storage_path);
        $ocrText = is_readable($absolute)
            ? $this->ocr->textFromFile($absolute)
            : '';
        $text = SlipText::merge(SlipText::fromUpload($document->original_filename, $bytes), $ocrText);
        $extraction = $this->engine->extract($document->original_filename, $text);
        $document->ocr_text = $ocrText === '' ? null : $ocrText;
        $this->replaceItems($document, $extraction);

        return $extraction;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function applyReview(TaxDocument $document, array $payload): TaxDocument
    {
        $this->guardUnconfirmed($document);

        if (array_key_exists('kind', $payload)) {
            $document->kind = SlipKind::from((string) $payload['kind']);
        }
        if (array_key_exists('supplier', $payload)) {
            $document->supplier = $this->nullableString($payload['supplier'] ?? null);
        }
        if (array_key_exists('occurred_on', $payload)) {
            $document->occurred_on = $this->nullableDate($payload['occurred_on'] ?? null);
        }
        if (array_key_exists('property_label', $payload)) {
            $document->property_label = $this->nullableString($payload['property_label'] ?? null);
        }
        $document->save();

        if (isset($payload['items']) && is_array($payload['items'])) {
            $document->slipItems()->delete();
            foreach (array_values($payload['items']) as $index => $row) {
                if (! is_array($row)) {
                    continue;
                }
                TaxSlipItem::query()->create([
                    'tax_document_id' => $document->id,
                    'sort_order' => $index,
                    'description' => (string) ($row['description'] ?? ''),
                    'quantity' => max(1, (int) ($row['quantity'] ?? 1)),
                    'line_total_cents' => isset($row['line_total_cents']) ? (int) $row['line_total_cents'] : null,
                    'catalogue_key' => $this->nullableString($row['catalogue_key'] ?? null),
                    'treatment' => SlipItemTreatment::tryFrom((string) ($row['treatment'] ?? '')) ?? SlipItemTreatment::Unknown,
                    'taxable' => array_key_exists('taxable', $row) ? $row['taxable'] : null,
                    'tax_line_code' => $this->nullableString($row['tax_line_code'] ?? null),
                ]);
            }
        }

        $document->gaps = array_map(
            static fn (SlipGap $gap): string => $gap->value,
            $this->gapsFrom($document->fresh(['slipItems'])),
        );
        $document->save();

        return $document->fresh(['slipItems']) ?? $document;
    }

    public function confirm(TaxDocument $document, User $user): TaxDocument
    {
        $this->guardUnconfirmed($document);
        $document->load('slipItems');
        $gaps = $this->gapsFrom($document);
        $blocking = array_filter(
            $gaps,
            static fn (SlipGap $gap): bool => in_array($gap, [
                SlipGap::MissingDate,
                SlipGap::MissingKind,
                SlipGap::MissingItems,
                SlipGap::MissingItemAmount,
            ], true),
        );
        if ($blocking !== []) {
            throw ValidationException::withMessages([
                'gaps' => 'Fill the date, type of slip, and every item amount before confirming.',
            ]);
        }

        DB::transaction(function () use ($document, $user): void {
            $document->review_status = SlipReviewStatus::Confirmed;
            $document->confirmed_by = $user->id;
            $document->confirmed_at = now();
            $document->gaps = [];
            $document->save();

            foreach ($this->claimableTotals($document) as $code => $cents) {
                if ($cents === 0) {
                    continue;
                }
                $definition = $this->catalogue->get($code);
                TaxLineItem::query()->create([
                    'tax_profile_id' => $document->tax_profile_id,
                    'tax_document_id' => $document->id,
                    'code' => $code,
                    'direction' => $definition->direction,
                    'amount_cents' => $cents,
                    'occurred_on' => $document->occurred_on?->toDateString(),
                    'supplier' => $document->supplier,
                    'property_label' => $document->property_label,
                    'status' => LineStatus::Confirmed,
                    'provenance' => LineProvenance::SlipReview,
                    'source_system' => 'tax',
                    'source_entity' => 'tax_document',
                    'source_id' => $document->id.':'.$code,
                    'created_by' => $user->id,
                    'confirmed_by' => $user->id,
                    'confirmed_at' => now(),
                ]);
            }
        });

        return $document->fresh(['slipItems']) ?? $document;
    }

    private function replaceItems(TaxDocument $document, SlipExtraction $extraction): void
    {
        $document->slipItems()->delete();
        foreach ($extraction->items as $index => $item) {
            TaxSlipItem::query()->create([
                'tax_document_id' => $document->id,
                'sort_order' => $index,
                'description' => $item->description,
                'quantity' => $item->quantity,
                'line_total_cents' => $item->lineTotalCents,
                'catalogue_key' => $item->catalogueKey,
                'treatment' => $item->treatment,
                'taxable' => $item->taxable,
                'tax_line_code' => $item->taxLineCode,
            ]);
        }

        $document->kind = $extraction->kind;
        $document->supplier = $extraction->supplier;
        $document->occurred_on = $this->nullableDate($extraction->occurredOn);
        $document->printed_total_cents = $extraction->printedTotalCents;
        $document->review_status = SlipReviewStatus::NeedsReview;
        $document->gaps = array_map(static fn (SlipGap $gap): string => $gap->value, $extraction->gaps);
        $document->save();
    }

    /**
     * @return list<SlipGap>
     */
    private function gapsFrom(TaxDocument $document): array
    {
        $gaps = [];
        if ($document->occurred_on === null) {
            $gaps[] = SlipGap::MissingDate;
        }
        if ($document->kind === SlipKind::Unknown) {
            $gaps[] = SlipGap::MissingKind;
        }
        if (! filled($document->supplier)) {
            $gaps[] = SlipGap::MissingSupplier;
        }
        $items = $document->slipItems;
        if ($items->isEmpty()) {
            $gaps[] = SlipGap::MissingItems;
        }
        if ($items->contains(static fn (TaxSlipItem $item): bool => $item->line_total_cents === null)) {
            $gaps[] = SlipGap::MissingItemAmount;
        }
        if ($items->contains(static fn (TaxSlipItem $item): bool => $item->taxable === null || $item->treatment === SlipItemTreatment::Unknown)) {
            $gaps[] = SlipGap::UnknownItem;
        }

        return $gaps;
    }

    /**
     * @return array<string, int>
     */
    private function claimableTotals(TaxDocument $document): array
    {
        $totals = [];
        foreach ($document->slipItems as $item) {
            if ($item->taxable !== true || $item->line_total_cents === null) {
                continue;
            }
            $code = $item->tax_line_code ?: $this->defaultCode($document->kind);
            $totals[$code] = ($totals[$code] ?? 0) + (int) $item->line_total_cents;
        }

        return $totals;
    }

    private function defaultCode(SlipKind $kind): string
    {
        return match ($kind) {
            SlipKind::Medical => 'MEDICAL_QUALIFYING_EXPENSE',
            SlipKind::Property => 'RENTAL_REPAIR',
            SlipKind::Unknown => 'SLIP_UNCLASSIFIED',
        };
    }

    private function guardUnconfirmed(TaxDocument $document): void
    {
        if ($document->review_status === SlipReviewStatus::Confirmed) {
            throw ValidationException::withMessages([
                'review_status' => 'This slip is already confirmed.',
            ]);
        }
    }

    private function nullableString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }
        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    private function nullableDate(mixed $value): ?Carbon
    {
        $string = $this->nullableString($value);

        return $string === null ? null : Carbon::parse($string);
    }
}
