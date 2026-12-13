<?php

namespace FreePBX\modules\Xmlphonebook\Storage;

interface KeyValueStore
{
    public function get(string $bucket, string $key): mixed;

    public function set(string $bucket, string $key, mixed $value): void;

    /** @return array<string, mixed> */
    public function all(string $bucket): array;

    public function delete(string $bucket, string $key): void;

    public function clear(string $bucket): void;
}
