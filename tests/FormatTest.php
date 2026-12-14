<?php

use FreePBX\modules\Xmlphonebook\Contact\Contact;
use FreePBX\modules\Xmlphonebook\Contact\PhoneNumber;
use FreePBX\modules\Xmlphonebook\Contact\PhoneType;
use FreePBX\modules\Xmlphonebook\Feed\FeedRequest;
use FreePBX\modules\Xmlphonebook\Feed\PhonebookFormat;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class FormatTest extends TestCase
{
    private const SERVER = ['HTTP_HOST' => 'pbx:8443', 'HTTPS' => 'on', 'SERVER_ADDR' => '10.0.0.1', 'SERVER_PORT' => '8443'];

    private function contact(string $first, string ...$numbers): Contact
    {
        return new Contact($first, 'Smith & Co', '', array_map(
            static fn (string $number) => PhoneNumber::tryCreate($number, PhoneType::Work),
            $numbers,
        ));
    }

    private function render(PhonebookFormat $format, array $contacts, int $page = 1): SimpleXMLElement
    {
        $request = new FeedRequest($format, $page, 'http://pbx/xmlphonebook/phonebook_cisco.xml');

        return simplexml_load_string($request->formatter()->format($contacts));
    }

    public static function roots(): array
    {
        return [
            [PhonebookFormat::Grandstream, 'AddressBook'],
            [PhonebookFormat::Yealink, 'YealinkIPPhoneDirectory'],
            [PhonebookFormat::Cisco, 'CiscoIPPhoneDirectory'],
            [PhonebookFormat::Snom, 'SnomIPPhoneDirectory'],
            [PhonebookFormat::Polycom, 'directory'],
            [PhonebookFormat::Zoiper, 'Contacts'],
        ];
    }

    #[DataProvider('roots')]
    public function testEveryFormatIsValidWhenEmpty(PhonebookFormat $format, string $root): void
    {
        self::assertSame($root, $this->render($format, [])->getName());
    }

    public function testYealinkGroupsNumbersUnderOneEntry(): void
    {
        $xml = $this->render(PhonebookFormat::Yealink, [$this->contact('Ada', '1', '2')]);

        self::assertCount(1, $xml->DirectoryEntry);
        self::assertSame('Ada Smith & Co', (string) $xml->DirectoryEntry->Name);
        self::assertCount(2, $xml->DirectoryEntry->Telephone);
    }

    public function testSnomRepeatsTheEntryForEachNumber(): void
    {
        $xml = $this->render(PhonebookFormat::Snom, [$this->contact('Ada', '1', '2')]);

        self::assertCount(2, $xml->DirectoryEntry);
        self::assertSame('Ada Smith & Co (Work)', (string) $xml->DirectoryEntry[1]->Name);
        self::assertSame('2', (string) $xml->DirectoryEntry[1]->Telephone);
    }

    public function testPolycomKeepsNumbersUniqueAndNamesShort(): void
    {
        $xml = $this->render(PhonebookFormat::Polycom, [
            $this->contact(str_repeat('é', 30), '1', '2'),
            $this->contact('Bob', '1'),
        ]);

        self::assertCount(2, $xml->item_list->item);
        self::assertSame(str_repeat('é', 20), (string) $xml->item_list->item[0]->fn);
        self::assertSame('2', (string) $xml->item_list->item[1]->ct);
    }

    public function testZoiperDescribesEachNumberWithTwoTypes(): void
    {
        $numbers = array_map(
            static fn (PhoneType $type) => PhoneNumber::tryCreate((string) strlen($type->name), $type),
            [PhoneType::Work, PhoneType::Home, PhoneType::Mobile],
        );
        $xml = $this->render(PhonebookFormat::Zoiper, [new Contact('Ada', 'Lovelace', 'Smith & Co', $numbers)]);

        self::assertSame('1', (string) $xml->Contact['id']);
        self::assertSame('Ada Lovelace', (string) $xml->Contact->Name->Display);
        self::assertSame('Smith & Co', (string) $xml->Contact->Info->Company);
        $types = [];
        foreach ($xml->Contact->Phone as $phone) {
            $types[] = [(string) $phone->Type[0], (string) $phone->Type[1]];
        }
        self::assertSame([['Work', 'Phone'], ['Home', 'Phone'], ['Work', 'Cell']], $types);
    }

    public function testZoiperLinksToPhotos(): void
    {
        $numbers = [PhoneNumber::tryCreate('1', PhoneType::Work)];
        $xml = $this->render(PhonebookFormat::Zoiper, [
            new Contact('Ada', 'Lovelace', '', $numbers, 'Ada Lovelace', 7),
            new Contact('Alan', 'Turing', '', $numbers, 'Alan Turing'),
        ]);

        self::assertSame('http://pbx/xmlphonebook/photo_7.png', (string) $xml->Contact[0]->Avatar->URL);
        self::assertCount(0, $xml->Contact[1]->Avatar);
    }

    public function testCachedCopiesAreSeparatePerAddressWhenTheyContainUrls(): void
    {
        foreach ([PhonebookFormat::Zoiper, PhonebookFormat::Cisco] as $format) {
            self::assertNotSame(
                (new FeedRequest($format, 1, 'http://a/x.xml'))->variant(),
                (new FeedRequest($format, 1, 'http://b/x.xml'))->variant(),
            );
        }
    }

    public function testCiscoPagesAfterThirtyTwoEntries(): void
    {
        $contacts = array_map(fn (int $i) => $this->contact("P$i", (string) $i), range(1, 70));

        $first = $this->render(PhonebookFormat::Cisco, $contacts);
        $last = $this->render(PhonebookFormat::Cisco, $contacts, 99);

        self::assertCount(32, $first->DirectoryEntry);
        self::assertSame(['Dial', 'Exit', 'Next'], array_map('strval', $first->xpath('//SoftKeyItem/Name')));
        self::assertSame('http://pbx/xmlphonebook/phonebook_cisco.xml?page=2', (string) $first->xpath('//SoftKeyItem/URL')[2]);
        self::assertCount(6, $last->DirectoryEntry);
        self::assertSame(['Dial', 'Exit', 'Previous'], array_map('strval', $last->xpath('//SoftKeyItem/Name')));
    }

    public function testCiscoOmitsSoftKeysForASinglePage(): void
    {
        self::assertCount(0, $this->render(PhonebookFormat::Cisco, [$this->contact('Ada', '1')])->SoftKeyItem);
    }

    public function testReadsTheRequest(): void
    {
        $request = FeedRequest::fromGlobals(['format' => 'cisco', 'page' => '3'], self::SERVER);

        self::assertSame(PhonebookFormat::Cisco, $request->format);
        self::assertSame(3, $request->page);
        self::assertSame('https://pbx:8443/xmlphonebook/phonebook_cisco.xml', $request->url);
    }

    public function testDefaultsAndRejectsUntrustedInput(): void
    {
        $request = FeedRequest::fromGlobals(['format' => '', 'page' => '-1'], ['HTTP_HOST' => 'a"><b'] + self::SERVER);

        self::assertSame(PhonebookFormat::Grandstream, $request->format);
        self::assertSame(1, $request->page);
        self::assertStringStartsWith('https://10.0.0.1:8443/', $request->url);
        self::assertNull(FeedRequest::fromGlobals(['format' => 'nokia'], self::SERVER));
        self::assertNull(FeedRequest::fromGlobals(['format' => ['x']], self::SERVER));
    }
}
