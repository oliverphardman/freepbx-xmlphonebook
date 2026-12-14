<?php

namespace FreePBX\modules\Xmlphonebook\Contact;

final class SortedContactSource implements ContactSource
{
    public function __construct(private readonly ContactSource $source)
    {
    }

    public function availableGroups(): array
    {
        return $this->source->availableGroups();
    }

    public function photo(int $photoId, array $groupIds): ?string
    {
        return $this->source->photo($photoId, $groupIds);
    }

    public function contactsIn(array $groupIds): array
    {
        $contacts = $this->source->contactsIn($groupIds);
        usort($contacts, static fn (Contact $a, Contact $b): int => strnatcasecmp(self::key($a), self::key($b)));

        return $contacts;
    }

    private static function key(Contact $contact): string
    {
        return str_replace(' ', "\x01", $contact->displayName);
    }
}
