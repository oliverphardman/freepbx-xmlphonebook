<?php

namespace FreePBX\modules\Xmlphonebook\Contact;

final class ContactManagerSource implements ContactSource
{
    private const SHARED_GROUP_TYPES = ['internal', 'external'];

    private const PHONE_TYPES = [
        'home' => PhoneType::Home,
        'cell' => PhoneType::Mobile,
    ];

    public function __construct(private readonly object $contactManager)
    {
    }

    public function availableGroups(): array
    {
        $groups = [];
        foreach ($this->contactManager->getGroups() as $group) {
            if (in_array($group['type'], self::SHARED_GROUP_TYPES, true)) {
                $groups[(int) $group['id']] = $group['name'];
            }
        }

        return $groups;
    }

    public function contactsIn(array $groupIds): array
    {
        $contacts = [];
        foreach ($this->entriesIn($groupIds) as $id => $entry) {
            $contact = $this->toContact($id, $entry);
            if ($contact !== null) {
                $key = serialize([$contact->displayName, $contact->firstName, $contact->lastName, $contact->company, $contact->numbers]);
                if (!isset($contacts[$key]) || $contacts[$key]->photoId === null) {
                    $contacts[$key] = $contact;
                }
            }
        }

        return array_values($contacts);
    }

    public function photo(int $photoId, array $groupIds): ?string
    {
        foreach ($this->entriesIn($groupIds) as $id => $entry) {
            if ($id !== $photoId) {
                continue;
            }
            $image = ($entry['type'] ?? '') === 'internal'
                ? $this->contactManager->getImageByID($entry['user'], false, 'internal')
                : $this->contactManager->getImageByID($id, false, 'external');

            return $image['image'] ?? null;
        }

        return null;
    }

    /** @return iterable<int, array> entries of the shared groups, keyed by entry ID */
    private function entriesIn(array $groupIds): iterable
    {
        foreach (array_intersect($groupIds, array_keys($this->availableGroups())) as $groupId) {
            foreach ($this->contactManager->getEntriesByGroupID($groupId) as $id => $entry) {
                yield (int) $id => $entry;
            }
        }
    }

    private function toContact(int $id, array $entry): ?Contact
    {
        $firstName = trim((string) ($entry['fname'] ?? ''));
        $lastName = trim((string) ($entry['lname'] ?? ''));
        $company = trim((string) ($entry['company'] ?? ''));
        if ($firstName === '' && $lastName === '') {
            $firstName = trim((string) ($entry['displayname'] ?? '')) ?: $company;
        }
        $numbers = $this->toNumbers($entry);

        return $firstName . $lastName === '' || $numbers === []
            ? null
            : new Contact(
                $firstName,
                $lastName,
                $company,
                $numbers,
                trim((string) ($entry['displayname'] ?? '')) ?: trim("$firstName $lastName"),
                empty($entry['image']) ? null : $id,
            );
    }

    /** @return list<PhoneNumber> */
    private function toNumbers(array $entry): array
    {
        $candidates = [PhoneNumber::tryCreate((string) ($entry['default_extension'] ?? ''), PhoneType::Work)];
        foreach ($entry['numbers'] ?? [] as $number) {
            if (in_array('fax', $number['flags'] ?? [], true)) {
                continue;
            }
            $candidates[] = PhoneNumber::tryCreate(
                (string) $number['number'],
                self::PHONE_TYPES[$number['type']] ?? PhoneType::Work,
            );
        }

        $numbers = [];
        foreach (array_filter($candidates) as $number) {
            $numbers[$number->number] ??= $number;
        }

        return array_values($numbers);
    }
}
