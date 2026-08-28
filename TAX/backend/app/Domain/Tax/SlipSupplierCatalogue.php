<?php

namespace App\Domain\Tax;

use JsonException;
use RuntimeException;

final class SlipSupplierCatalogue
{
    /** @var list<array{alias: string, supplier: SlipSupplier}> */
    private array $aliases = [];

    /**
     * @param  list<SlipSupplier>  $suppliers
     */
    public function __construct(array $suppliers)
    {
        $pairs = [];
        foreach ($suppliers as $supplier) {
            foreach ($supplier->aliases as $alias) {
                $normalised = strtolower(trim($alias));
                if ($normalised === '') {
                    continue;
                }
                $pairs[] = ['alias' => $normalised, 'supplier' => $supplier];
            }
        }
        usort($pairs, static fn (array $a, array $b): int => strlen($b['alias']) <=> strlen($a['alias']));
        $this->aliases = $pairs;
    }

    public static function fromFile(string $path): self
    {
        if (! is_file($path)) {
            throw new RuntimeException("Slip supplier catalogue missing at {$path}.");
        }

        try {
            /** @var array{suppliers?: list<array<string, mixed>>} $payload */
            $payload = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new RuntimeException("Slip supplier catalogue is not valid JSON: {$e->getMessage()}", 0, $e);
        }

        $rows = $payload['suppliers'] ?? null;
        if (! is_array($rows) || $rows === []) {
            throw new RuntimeException('Slip supplier catalogue has no suppliers.');
        }

        $suppliers = [];
        foreach ($rows as $row) {
            $kind = SlipKind::tryFrom((string) ($row['kind'] ?? ''));
            $aliases = $row['aliases'] ?? [];
            if ($kind === null || ! is_array($aliases) || $aliases === []) {
                throw new RuntimeException('Slip supplier catalogue row is missing kind or aliases.');
            }
            $suppliers[] = new SlipSupplier(
                key: (string) $row['key'],
                label: (string) $row['label'],
                kind: $kind,
                aliases: array_values($aliases),
            );
        }

        return new self($suppliers);
    }

    public function match(string $haystack): ?SlipSupplier
    {
        $hay = strtolower($haystack);
        foreach ($this->aliases as $pair) {
            if (str_contains($hay, $pair['alias'])) {
                return $pair['supplier'];
            }
        }

        return null;
    }
}
