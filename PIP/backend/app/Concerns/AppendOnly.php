<?php

namespace App\Concerns;

use RuntimeException;

trait AppendOnly
{
    public function update(array $attributes = [], array $options = []): bool
    {
        throw new RuntimeException(class_basename(static::class).' records are append-only and cannot be updated.');
    }

    public function delete(): ?bool
    {
        throw new RuntimeException(class_basename(static::class).' records are append-only and cannot be deleted.');
    }

    public function forceDelete(): ?bool
    {
        throw new RuntimeException(class_basename(static::class).' records are append-only and cannot be deleted.');
    }
}
