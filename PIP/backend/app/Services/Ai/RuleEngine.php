<?php

namespace App\Services\Ai;

use App\Support\ZaParse;

class RuleEngine
{
    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    public function extract(string $task, array $data): ?array
    {
        return match ($task) {
            'extract_listing_price' => $this->extractListingPrice($data),
            'extract_levies' => $this->extractLevies($data),
            default => null,
        };
    }

    public function needsAi(string $task, array $data, ?array $ruleResult): bool
    {
        if ($ruleResult !== null) {
            return false;
        }

        return match ($task) {
            'summarize_document', 'explain_deal', 'resolve_conflict' => true,
            default => ! empty($data['raw_text'] ?? $data['content'] ?? null),
        };
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    private function extractListingPrice(array $data): ?array
    {
        $text = $data['raw_text'] ?? $data['content'] ?? '';

        if (preg_match('/R\s*([\d][\d\s\x{00A0}.,]*)/iu', $text, $matches)) {
            $cents = ZaParse::moneyToCents($matches[1]);
            if ($cents !== null) {
                $price = $cents / 100;
                if ($price > 100_000) {
                    return ['listing_price' => $price, 'confidence' => 0.8];
                }
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    private function extractLevies(array $data): ?array
    {
        $text = $data['raw_text'] ?? $data['content'] ?? '';

        if (preg_match('/lev(?:y|ies)\s*(?:of\s*)?R\s*([\d][\d\s\x{00A0}.,]*)/iu', $text, $matches)) {
            $cents = ZaParse::moneyToCents($matches[1]);
            if ($cents !== null) {
                return ['monthly_levies' => $cents / 100, 'confidence' => 0.75];
            }
        }

        return null;
    }
}
