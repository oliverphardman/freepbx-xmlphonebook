<?php

namespace FreePBX\modules\Xmlphonebook\Contact;

interface ContactSource
{
    /**
     * @param list<int> $groupIds
     * @return list<Contact>
     */
    public function contactsIn(array $groupIds): array;

    /** @return array<int, string> group names keyed by ID */
    public function availableGroups(): array;
}
