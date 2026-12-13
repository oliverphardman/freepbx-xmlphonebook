<?php

namespace FreePBX\modules\Xmlphonebook\Feed;

use Closure;
use FreePBX\modules\Xmlphonebook\Contact\ContactSource;
use FreePBX\modules\Xmlphonebook\Storage\KeyValueStore;

final class CachedPhonebookBuilder implements PhonebookBuilder
{
    public const BUCKET = 'cache';

    public function __construct(
        private readonly PhonebookBuilder $builder,
        private readonly ContactSource $contacts,
        private readonly KeyValueStore $store,
        private readonly int $minutes,
        private readonly string $variant,
        private readonly Closure $clock,
    ) {
    }

    public function build(array $groupIds): string
    {
        $shared = array_values(array_intersect($groupIds, array_keys($this->contacts->availableGroups())));
        sort($shared);
        $key = hash('sha256', $this->variant . '|' . implode(',', $shared));
        $now = ($this->clock)();

        $cached = $this->store->get(self::BUCKET, $key);
        if ($cached !== null && $cached['expires'] > $now) {
            return $cached['xml'];
        }

        $xml = $this->builder->build($shared);
        $this->dropExpired($now);
        $this->store->set(self::BUCKET, $key, ['xml' => $xml, 'expires' => $now + $this->minutes * 60]);

        return $xml;
    }

    private function dropExpired(int $now): void
    {
        foreach ($this->store->all(self::BUCKET) as $key => $entry) {
            if ($entry['expires'] <= $now) {
                $this->store->delete(self::BUCKET, $key);
            }
        }
    }
}
