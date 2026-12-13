<?php

namespace FreePBX\modules\Xmlphonebook;

use FreePBX\modules\Xmlphonebook\Storage\KeyValueStore;
use InvalidArgumentException;

final class Settings
{
    public const MAX_CACHE_MINUTES = 1440;

    private const BUCKET = 'settings';

    private const CACHE_MINUTES = 'cacheMinutes';

    public function __construct(private readonly KeyValueStore $store)
    {
    }

    public function cacheMinutes(): int
    {
        return (int) $this->store->get(self::BUCKET, self::CACHE_MINUTES);
    }

    public function setCacheMinutes(string|int $minutes): void
    {
        $value = filter_var($minutes, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 0, 'max_range' => self::MAX_CACHE_MINUTES],
        ]);
        if ($value === false) {
            throw new InvalidArgumentException(sprintf(
                'The cache lifetime must be a whole number of minutes from 0 to %d.',
                self::MAX_CACHE_MINUTES,
            ));
        }
        $this->store->set(self::BUCKET, self::CACHE_MINUTES, $value);
    }
}
