<?php

namespace FreePBX\modules\Xmlphonebook\Storage;

final class ModuleConfigStore implements KeyValueStore
{
    public function __construct(private readonly object $module)
    {
    }

    public function get(string $bucket, string $key): mixed
    {
        $value = $this->module->getConfig($key, $bucket);

        return $value === false ? null : $value;
    }

    public function set(string $bucket, string $key, mixed $value): void
    {
        $this->module->setConfig($key, $value, $bucket);
    }

    public function all(string $bucket): array
    {
        return $this->module->getAll($bucket) ?: [];
    }

    public function delete(string $bucket, string $key): void
    {
        $this->module->setConfig($key, false, $bucket);
    }

    public function clear(string $bucket): void
    {
        $this->module->delById($bucket);
    }
}
