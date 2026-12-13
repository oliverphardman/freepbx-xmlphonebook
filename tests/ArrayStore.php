<?php

use FreePBX\modules\Xmlphonebook\Storage\KeyValueStore;

final class ArrayStore implements KeyValueStore
{
    private array $values = [];

    public function get(string $bucket, string $key): mixed
    {
        return $this->values[$bucket][$key] ?? null;
    }

    public function set(string $bucket, string $key, mixed $value): void
    {
        $this->values[$bucket][$key] = $value;
    }

    public function all(string $bucket): array
    {
        return $this->values[$bucket] ?? [];
    }

    public function delete(string $bucket, string $key): void
    {
        unset($this->values[$bucket][$key]);
    }

    public function clear(string $bucket): void
    {
        unset($this->values[$bucket]);
    }
}
