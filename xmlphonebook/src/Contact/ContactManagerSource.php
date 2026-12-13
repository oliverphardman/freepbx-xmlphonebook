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
        foreach (array_intersect($groupIds, array_keys($this->availableGroups())) as $groupId) {
            foreach ($this->contactManager->getEntriesByGroupID($groupId) as $entry) {
                $contact = $this->toContact($entry);
                if ($contact !== null) {
                    $contacts[serialize($contact)] = $contact;
                }
            }
        }
        $contacts = array_values($contacts);
        usort($contacts, static fn (Contact $a, Contact $b): int => strnatcasecmp(
            "$a->lastName $a->firstName",
            "$b->lastName $b->firstName",
        ));

        return $contacts;
    }

    private function toContact(array $entry): ?Contact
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
            : new Contact($firstName, $lastName, $company, $numbers);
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
