<?php

namespace App\Domain\Documents;

use DateTimeImmutable;

/**
 * Deterministic extraction of a proposed money fact from statement text.
 * OCR only supplies the string; this class never posts a record (L §18, §20).
 */
final class StatementProposalParser
{
    public const VERSION = '1';

    public function parse(string $text, string $kind): ?StatementProposal
    {
        $amountCents = $this->firstZarCents($text);
        $on = $this->firstDate($text);
        if ($amountCents === null || $on === null) {
            return null;
        }

        $catalogue = $kind === 'levy' ? DocumentKind::LevyStatement : DocumentKind::tryFrom($kind);

        return match ($catalogue) {
            DocumentKind::LevyStatement => $this->expense('levy', $amountCents, $on, 'Levy from the statement'),
            DocumentKind::SpecialLevyResolution => $this->expense('special_levy', $amountCents, $on, 'Special levy from the resolution'),
            DocumentKind::MunicipalBill => $this->expense('rates', $amountCents, $on, 'Municipal bill'),
            DocumentKind::InsuranceSchedule => $this->expense('insurance', $amountCents, $on, 'Insurance schedule'),
            DocumentKind::MaintenanceInvoice => $this->expense('maintenance', $amountCents, $on, 'Maintenance invoice'),
            DocumentKind::RentalStatement => new StatementProposal(
                'rental_receipt',
                [
                    'amount_cents' => $amountCents,
                    'received_on' => $on->format('Y-m-d'),
                ],
                "Proposed rental receipt {$amountCents}c on {$on->format('Y-m-d')}. A human must confirm.",
            ),
            DocumentKind::BondStatement => new StatementProposal(
                'bond_movement',
                [
                    'type' => 'scheduled_repayment',
                    'amount_cents' => $amountCents,
                    'occurred_on' => $on->format('Y-m-d'),
                ],
                "Proposed bond movement {$amountCents}c on {$on->format('Y-m-d')}. A human must confirm.",
            ),
            default => $this->expense('other', $amountCents, $on, 'Document'),
        };
    }

    private function expense(string $category, int $amountCents, DateTimeImmutable $on, string $label): StatementProposal
    {
        $iso = $on->format('Y-m-d');

        return new StatementProposal(
            'expense',
            [
                'category' => $category,
                'amount_cents' => $amountCents,
                'occurred_on' => $iso,
                'relates_to_on' => $on->modify('first day of this month')->format('Y-m-d'),
                'note' => $label,
            ],
            "{$label}: {$amountCents}c on {$iso}. A human must confirm before it is an actual.",
        );
    }

    public function firstZarCents(string $text): ?int
    {
        if (preg_match('/R\s*([0-9]{1,3}(?:,[0-9]{3})+|[0-9]+)(?:\.([0-9]{2}))?/', $text, $match) !== 1) {
            return null;
        }
        $rand = (int) str_replace(',', '', $match[1]);
        $cents = isset($match[2]) ? (int) $match[2] : 0;

        return $rand * 100 + $cents;
    }

    public function firstDate(string $text): ?DateTimeImmutable
    {
        if (preg_match('/\b(\d{4})-(\d{2})-(\d{2})\b/', $text, $iso) === 1) {
            return new DateTimeImmutable($iso[0]);
        }
        if (preg_match(
            '/\b(\d{1,2})\s+(January|February|March|April|May|June|July|August|September|October|November|December)\s+(\d{4})\b/i',
            $text,
            $named,
        ) === 1) {
            return new DateTimeImmutable($named[1].' '.$named[2].' '.$named[3]);
        }

        return null;
    }
}
