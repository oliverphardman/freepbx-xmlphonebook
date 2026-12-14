<?php

namespace FreePBX\modules\Xmlphonebook\Contact;

interface ContactSource
{
    /**
     * @param list<int> $groupIds
     * @return list<Contact>
     */
    public function contactsIn(array $groupIds): array;

    /**
     * @param list<int> $groupIds
     * @return ?string PNG data, only for a contact in one of the groups
     */
    public function photo(int $photoId, array $groupIds): ?string;

    /** @return array<int, string> group names keyed by ID */
    public function availableGroups(): array;
}
