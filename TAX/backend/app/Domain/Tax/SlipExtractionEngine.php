<?php

namespace App\Domain\Tax;

/**
 * Reads a slip's text (filename + printable body + OCR text from intake)
 * against the supplier and common-item catalogues. Proposes; a human confirms.
 * Does not call an LLM (K §5 / §13).
 */
final class SlipExtractionEngine
{
    public function __construct(
        private readonly SlipSupplierCatalogue $suppliers,
        private readonly SlipItemCatalogue $items,
    ) {}

    public static function fromDataDir(string $dir): self
    {
        return new self(
            SlipSupplierCatalogue::fromFile($dir.'/slip_suppliers.json'),
            SlipItemCatalogue::fromFile($dir.'/slip_items.json'),
        );
    }

    public function extract(string $filename, string $text): SlipExtraction
    {
        $haystack = trim($filename."\n".$text);
        $supplier = $this->suppliers->match($haystack);
        $items = $this->parseItems($text !== '' ? $text : $haystack);
        $printedTotal = $this->parsePrintedTotal($haystack);
        $occurredOn = $this->parseDate($haystack);
        $kind = $supplier !== null ? $supplier->kind : $this->kindFromItems($items);
        $gaps = $this->gaps($kind, $supplier, $occurredOn, $items, $printedTotal);

        return new SlipExtraction(
            kind: $kind,
            supplier: $supplier?->label,
            occurredOn: $occurredOn,
            items: $items,
            printedTotalCents: $printedTotal,
            gaps: $gaps,
        );
    }

    /**
     * @return list<ExtractedSlipItem>
     */
    private function parseItems(string $text): array
    {
        $items = [];
        foreach (preg_split("/\r\n|\n|\r/", $text) ?: [] as $line) {
            $item = $this->parseLine(trim($line));
            if ($item !== null) {
                $items[] = $item;
            }
        }

        return $items;
    }

    private function parseLine(string $line): ?ExtractedSlipItem
    {
        if ($line === '' || $this->isSkippable($line)) {
            return null;
        }
        if (preg_match('/^(.*?)\s+R?\s*(\d+[.,]\d{2})$/', $line, $match) !== 1) {
            return null;
        }

        $description = trim($match[1]);
        $cents = SlipMoney::randsToCents($match[2]);
        if ($description === '' || $cents === null) {
            return null;
        }

        $catalogue = $this->items->match($description);

        return new ExtractedSlipItem(
            description: $description,
            quantity: 1,
            lineTotalCents: $cents,
            catalogueKey: $catalogue?->key,
            treatment: $catalogue !== null ? $catalogue->treatment : SlipItemTreatment::Unknown,
            taxable: $catalogue?->taxable,
            taxLineCode: $catalogue?->taxLineCode,
        );
    }

    private function isSkippable(string $line): bool
    {
        return preg_match('/^(total|subtotal|vat|tax|amount due|change|tender|cash|card)\b/i', $line) === 1
            || preg_match('/^\d{1,2}[\/.\-]\d{1,2}[\/.\-]\d{2,4}$/', $line) === 1
            || preg_match('/^\d{4}-\d{2}-\d{2}$/', $line) === 1;
    }

    private function parsePrintedTotal(string $text): ?int
    {
        if (preg_match('/\btotal(?:\s+due)?\s+R?\s*(\d+[.,]\d{2})\b/i', $text, $match) !== 1) {
            return null;
        }

        return SlipMoney::randsToCents($match[1]);
    }

    private function parseDate(string $text): ?string
    {
        if (preg_match('/\b(\d{4})-(\d{2})-(\d{2})\b/', $text, $match) === 1) {
            $year = (int) $match[1];
            $month = (int) $match[2];
            $day = (int) $match[3];
            if (checkdate($month, $day, $year)) {
                return sprintf('%04d-%02d-%02d', $year, $month, $day);
            }
        }
        if (preg_match('/\b(\d{1,2})[\/.\-](\d{1,2})[\/.\-](\d{4})\b/', $text, $match) !== 1) {
            return null;
        }
        $day = (int) $match[1];
        $month = (int) $match[2];
        $year = (int) $match[3];
        if (! checkdate($month, $day, $year)) {
            return null;
        }

        return sprintf('%04d-%02d-%02d', $year, $month, $day);
    }

    /**
     * @param  list<ExtractedSlipItem>  $items
     */
    private function kindFromItems(array $items): SlipKind
    {
        foreach ($items as $item) {
            if ($item->treatment === SlipItemTreatment::QualifyingMedical) {
                return SlipKind::Medical;
            }
            if ($item->treatment === SlipItemTreatment::RentalRepair) {
                return SlipKind::Property;
            }
        }

        return SlipKind::Unknown;
    }

    /**
     * @param  list<ExtractedSlipItem>  $items
     * @return list<SlipGap>
     */
    private function gaps(
        SlipKind $kind,
        ?SlipSupplier $supplier,
        ?string $occurredOn,
        array $items,
        ?int $printedTotal,
    ): array {
        $gaps = [];
        if ($occurredOn === null) {
            $gaps[] = SlipGap::MissingDate;
        }
        if ($kind === SlipKind::Unknown) {
            $gaps[] = SlipGap::MissingKind;
        }
        if ($supplier === null) {
            $gaps[] = SlipGap::MissingSupplier;
        }
        if ($items === []) {
            $gaps[] = SlipGap::MissingItems;
        }
        foreach ($items as $item) {
            if ($item->treatment === SlipItemTreatment::Unknown || $item->taxable === null) {
                $gaps[] = SlipGap::UnknownItem;
                break;
            }
        }
        $sum = 0;
        foreach ($items as $item) {
            $sum += $item->lineTotalCents;
        }
        if ($printedTotal !== null && $items !== [] && $printedTotal !== $sum) {
            $gaps[] = SlipGap::TotalMismatch;
        }

        return $gaps;
    }
}
