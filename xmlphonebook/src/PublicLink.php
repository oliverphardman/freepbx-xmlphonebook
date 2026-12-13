<?php

namespace FreePBX\modules\Xmlphonebook;

use RuntimeException;

final class PublicLink
{
    public function __construct(
        private readonly string $target,
        private readonly string $link,
    ) {
    }

    public function create(): void
    {
        if ($this->isOurs()) {
            return;
        }
        if (file_exists($this->link) || is_link($this->link)) {
            throw new RuntimeException("Cannot publish the phone book: $this->link already exists.");
        }
        if (!symlink($this->target, $this->link)) {
            throw new RuntimeException("Cannot publish the phone book: failed to create $this->link.");
        }
    }

    public function remove(): void
    {
        if ($this->isOurs() && !unlink($this->link)) {
            throw new RuntimeException("Failed to remove $this->link.");
        }
    }

    private function isOurs(): bool
    {
        return is_link($this->link) && readlink($this->link) === $this->target;
    }
}
