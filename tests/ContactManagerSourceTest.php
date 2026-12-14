<?php

use FreePBX\modules\Xmlphonebook\Contact\ContactManagerSource;
use FreePBX\modules\Xmlphonebook\Contact\PhoneType;
use FreePBX\modules\Xmlphonebook\Contact\SortedContactSource;
use PHPUnit\Framework\TestCase;

final class ContactManagerSourceTest extends TestCase
{
    private function source(array $entries): ContactManagerSource
    {
        return new ContactManagerSource(new class ($entries) {
            public function __construct(private array $entries)
            {
            }

            public function getGroups(): array
            {
                return [
                    ['id' => '1', 'name' => 'Staff', 'type' => 'internal'],
                    ['id' => '2', 'name' => 'Mine', 'type' => 'private'],
                    ['id' => '3', 'name' => 'Google', 'type' => 'external'],
                ];
            }

            public function getEntriesByGroupID(int $id): array
            {
                return $this->entries[$id] ?? [];
            }
        });
    }

    private function entry(string $first, string $last, array $numbers = [], array $extra = []): array
    {
        return $extra + ['fname' => $first, 'lname' => $last, 'numbers' => $numbers];
    }

    private function number(string $number, string $type = 'work', array $flags = []): array
    {
        return ['number' => $number, 'type' => $type, 'flags' => $flags];
    }

    public function testListsOnlySharedGroups(): void
    {
        self::assertSame([1 => 'Staff', 3 => 'Google'], $this->source([])->availableGroups());
    }

    public function testNeverReadsPrivateOrMissingGroups(): void
    {
        $source = $this->source([2 => [$this->entry('Secret', 'Person', [$this->number('1')])]]);

        self::assertSame([], $source->contactsIn([2, 99]));
    }

    public function testMapsNumbersAndSkipsFax(): void
    {
        [$contact] = $this->source([3 => [$this->entry('Ada', 'Lovelace', [
            $this->number('+44 (0) 7700 900-123', 'cell'),
            $this->number('020 7946 0000', 'home'),
            $this->number('020 7946 0001', 'other', ['fax']),
            $this->number('n/a'),
        ])]])->contactsIn([3]);

        self::assertSame(['+447700900123', '02079460000'], array_column($contact->numbers, 'number'));
        self::assertSame([PhoneType::Mobile, PhoneType::Home], array_column($contact->numbers, 'type'));
    }

    public function testUsesTheExtensionAndDisplayNameForInternalUsers(): void
    {
        $entry = $this->entry('', '', [], ['displayname' => 'Front Desk', 'default_extension' => '1001']);
        [$contact] = $this->source([1 => [$entry]])->contactsIn([1]);

        self::assertSame('Front Desk', $contact->firstName);
        self::assertSame('1001', $contact->numbers[0]->number);
    }

    public function testSkipsUnreachableOrNamelessEntries(): void
    {
        $source = $this->source([1 => [
            $this->entry('No', 'Number', [], ['default_extension' => 'none']),
            $this->entry('', '', [$this->number('100')]),
        ]]);

        self::assertSame([], $source->contactsIn([1]));
    }

    public function testRemovesDuplicatesAndKeepsTheOriginalOrder(): void
    {
        $zed = $this->entry('Amy', 'Zed', [$this->number('1')]);
        $abel = $this->entry('Bob', 'Abel', [$this->number('2')]);
        $contacts = $this->source([1 => [$zed, $abel], 3 => [$zed]])->contactsIn([1, 3]);

        self::assertSame(['Zed', 'Abel'], array_column($contacts, 'lastName'));
    }

    public function testSortsByDisplayName(): void
    {
        $source = new SortedContactSource($this->source([3 => [
            $this->entry('Zoe', 'Abel', [$this->number('1')]),
            $this->entry('Alan', 'Abel', [$this->number('4')]),
            $this->entry('Al', 'Zed', [$this->number('5')]),
            $this->entry('amy', 'Zed', [$this->number('2')]),
            $this->entry('Bob', 'Young', [$this->number('3')], ['displayname' => 'Plumber']),
        ]]));

        self::assertSame(['Al Zed', 'Alan Abel', 'amy Zed', 'Plumber', 'Zoe Abel'], array_column($source->contactsIn([3]), 'displayName'));
        self::assertSame([1 => 'Staff', 3 => 'Google'], $source->availableGroups());
    }
}
