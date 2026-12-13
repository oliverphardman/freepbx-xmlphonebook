<?php

namespace FreePBX\modules\Xmlphonebook\Access;

use InvalidArgumentException;

final class AccessRule
{
    private const MAX_DESCRIPTION_LENGTH = 100;

    /** @param list<int> $groupIds */
    private function __construct(
        public readonly ?int $id,
        public readonly IpNetwork $network,
        public readonly string $description,
        public readonly array $groupIds,
    ) {
    }

    public static function create(?int $id, string $network, string $description, array $groupIds): self
    {
        $description = trim($description);
        if (mb_strlen($description) > self::MAX_DESCRIPTION_LENGTH) {
            throw new InvalidArgumentException(
                sprintf('The description cannot exceed %d characters.', self::MAX_DESCRIPTION_LENGTH),
            );
        }
        $groupIds = array_values(array_unique(array_map('intval', $groupIds)));
        if ($groupIds === []) {
            throw new InvalidArgumentException('Select at least one contact group.');
        }

        return new self($id, IpNetwork::fromString($network), $description, $groupIds);
    }
}
