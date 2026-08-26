<?php

namespace App\Domain\Finance;

/**
 * Integer-cent money. Unit tests run without bcmath; every engine uses this.
 */
final readonly class Money
{
    public function __construct(
        public int $cents,
        public string $currency = 'ZAR',
    ) {}

    public static function of(int $cents, string $currency = 'ZAR'): self
    {
        return new self($cents, $currency);
    }

    public static function fromDecimalString(string $amount, string $currency = 'ZAR'): self
    {
        if (preg_match('/^(-?)(\d+)(?:\.(\d{1,2}))?$/', $amount, $m) !== 1) {
            throw new \InvalidArgumentException("Not a decimal money string: {$amount}");
        }

        $sign = $m[1] === '-' ? -1 : 1;
        $rand = (int) $m[2];
        $frac = str_pad($m[3] ?? '0', 2, '0');

        return new self($sign * ($rand * 100 + (int) $frac), $currency);
    }

    public function toDecimalString(): string
    {
        $sign = $this->cents < 0 ? '-' : '';
        $abs = abs($this->cents);

        return $sign.sprintf('%d.%02d', intdiv($abs, 100), $abs % 100);
    }

    public function plus(self $other): self
    {
        $this->assertSameCurrency($other);

        return new self($this->cents + $other->cents, $this->currency);
    }

    public function minus(self $other): self
    {
        $this->assertSameCurrency($other);

        return new self($this->cents - $other->cents, $this->currency);
    }

    private function assertSameCurrency(self $other): void
    {
        if ($this->currency !== $other->currency) {
            throw new \InvalidArgumentException('Currency mismatch.');
        }
    }
}
