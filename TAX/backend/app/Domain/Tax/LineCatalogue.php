<?php

namespace App\Domain\Tax;

use InvalidArgumentException;
use JsonException;
use RuntimeException;

/**
 * Versioned catalogue of SARS-shaped line codes. Loaded from JSON so a new
 * code is data, not a deploy of PHP (K §19.1).
 */
final class LineCatalogue
{
    /** @var array<string, LineCode> */
    private array $byCode = [];

    /**
     * @param  list<LineCode>  $codes
     */
    public function __construct(array $codes)
    {
        foreach ($codes as $code) {
            $this->byCode[$code->code] = $code;
        }
    }

    public static function fromFile(string $path): self
    {
        if (! is_file($path)) {
            throw new RuntimeException("Line catalogue missing at {$path}.");
        }

        try {
            /** @var array{codes?: list<array<string, mixed>>} $payload */
            $payload = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new RuntimeException("Line catalogue is not valid JSON: {$e->getMessage()}", 0, $e);
        }

        $rows = $payload['codes'] ?? null;
        if (! is_array($rows) || $rows === []) {
            throw new RuntimeException('Line catalogue has no codes.');
        }

        $codes = [];
        foreach ($rows as $row) {
            $codes[] = self::hydrate($row);
        }

        return new self($codes);
    }

    public function get(string $code): LineCode
    {
        if (! isset($this->byCode[$code])) {
            throw new InvalidArgumentException("Unknown line code '{$code}'.");
        }

        return $this->byCode[$code];
    }

    public function has(string $code): bool
    {
        return isset($this->byCode[$code]);
    }

    /**
     * @return list<LineCode>
     */
    public function all(): array
    {
        return array_values($this->byCode);
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private static function hydrate(array $row): LineCode
    {
        $direction = LineDirection::tryFrom((string) ($row['direction'] ?? ''));
        if ($direction === null) {
            throw new RuntimeException('Line catalogue row is missing a valid direction.');
        }

        return new LineCode(
            code: (string) $row['code'],
            direction: $direction,
            deductible: (bool) $row['deductible'],
            category: (string) $row['category'],
            label: (string) $row['label'],
            profileTypes: self::profileTypes($row['profile_types'] ?? null),
            itr12Section: (string) ($row['itr12_section'] ?? $row['category']),
        );
    }

    /**
     * Reindex and validate so a JSON object or gapped array still becomes the
     * `list` LineCode requires. `in_array` would tolerate holes; the constructor
     * contract would not.
     *
     * @return list<'personal'|'business'|'trust'>
     */
    private static function profileTypes(mixed $raw): array
    {
        if (! is_array($raw) || $raw === []) {
            throw new RuntimeException('Line catalogue row is missing profile_types.');
        }

        $types = [];
        foreach ($raw as $type) {
            if ($type !== 'personal' && $type !== 'business' && $type !== 'trust') {
                throw new RuntimeException('Line catalogue row has an invalid profile_type.');
            }
            $types[] = $type;
        }

        return $types;
    }
}
