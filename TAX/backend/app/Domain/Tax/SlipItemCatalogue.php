<?php

namespace App\Domain\Tax;

use JsonException;
use RuntimeException;

final class SlipItemCatalogue
{
    /** @var list<array{alias: string, item: SlipCatalogueItem}> */
    private array $aliases = [];

    /**
     * @param  list<SlipCatalogueItem>  $items
     */
    public function __construct(array $items)
    {
        $pairs = [];
        foreach ($items as $item) {
            foreach ($item->aliases as $alias) {
                $normalised = strtolower(trim($alias));
                if ($normalised === '') {
                    continue;
                }
                $pairs[] = ['alias' => $normalised, 'item' => $item];
            }
        }
        usort($pairs, static fn (array $a, array $b): int => strlen($b['alias']) <=> strlen($a['alias']));
        $this->aliases = $pairs;
    }

    public static function fromFile(string $path): self
    {
        if (! is_file($path)) {
            throw new RuntimeException("Slip item catalogue missing at {$path}.");
        }

        try {
            /** @var array{items?: list<array<string, mixed>>} $payload */
            $payload = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new RuntimeException("Slip item catalogue is not valid JSON: {$e->getMessage()}", 0, $e);
        }

        $rows = $payload['items'] ?? null;
        if (! is_array($rows) || $rows === []) {
            throw new RuntimeException('Slip item catalogue has no items.');
        }

        $items = [];
        foreach ($rows as $row) {
            $kind = SlipKind::tryFrom((string) ($row['kind'] ?? ''));
            $treatment = SlipItemTreatment::tryFrom((string) ($row['treatment'] ?? ''));
            $aliases = $row['aliases'] ?? [];
            if ($kind === null || $treatment === null || ! is_array($aliases) || $aliases === []) {
                throw new RuntimeException('Slip item catalogue row is missing kind, treatment or aliases.');
            }
            $code = $row['tax_line_code'] ?? null;
            $items[] = new SlipCatalogueItem(
                key: (string) $row['key'],
                aliases: array_values($aliases),
                kind: $kind,
                treatment: $treatment,
                taxable: array_key_exists('taxable', $row) ? (isset($row['taxable']) ? (bool) $row['taxable'] : null) : null,
                taxLineCode: ($code !== null && $code !== '') ? $code : null,
            );
        }

        return new self($items);
    }

    public function match(string $description): ?SlipCatalogueItem
    {
        $hay = strtolower($description);
        foreach ($this->aliases as $pair) {
            if (str_contains($hay, $pair['alias'])) {
                return $pair['item'];
            }
        }

        return null;
    }
}
