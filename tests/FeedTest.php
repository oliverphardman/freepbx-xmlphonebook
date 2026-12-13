<?php

use FreePBX\modules\Xmlphonebook\Access\AccessPolicy;
use FreePBX\modules\Xmlphonebook\Access\AccessRule;
use FreePBX\modules\Xmlphonebook\Access\RuleRepository;
use FreePBX\modules\Xmlphonebook\Client\ClientLog;
use FreePBX\modules\Xmlphonebook\Contact\Contact;
use FreePBX\modules\Xmlphonebook\Contact\ContactSource;
use FreePBX\modules\Xmlphonebook\Contact\PhoneNumber;
use FreePBX\modules\Xmlphonebook\Contact\PhoneType;
use FreePBX\modules\Xmlphonebook\Feed\FeedController;
use FreePBX\modules\Xmlphonebook\Feed\FeedRequest;
use FreePBX\modules\Xmlphonebook\Feed\GrandstreamFormatter;
use FreePBX\modules\Xmlphonebook\Feed\LivePhonebookBuilder;
use PHPUnit\Framework\TestCase;

final class FeedTest extends TestCase
{
    private array $logged = [];

    private ?ClientLog $clients = null;

    private function controller(ContactSource $source): FeedController
    {
        $rules = $this->createStub(RuleRepository::class);
        $rules->method('all')->willReturn([AccessRule::create(1, '10.20.0.50', '', [3])]);

        return new FeedController(
            new AccessPolicy($rules),
            static fn (FeedRequest $request) => new LivePhonebookBuilder($source, $request->formatter()),
            $this->clients = new ClientLog(new ArrayStore(), static fn (): int => 100),
            function (string $message): void {
                $this->logged[] = $message;
            },
        );
    }

    public function testRefusesUnknownAddressesWithoutReadingContacts(): void
    {
        $source = $this->createMock(ContactSource::class);
        $source->expects(self::never())->method('contactsIn');

        self::assertSame(403, $this->controller($source)->handle('10.20.0.2', new FeedRequest())->status);
    }

    public function testServesXmlForTheAllowedGroups(): void
    {
        $source = $this->createMock(ContactSource::class);
        $source->expects(self::once())->method('contactsIn')->with([3])->willReturn([
            new Contact('Ada', 'O\'Brien <&>' . "\x01", 'Engines', [PhoneNumber::tryCreate('1001', PhoneType::Mobile)]),
        ]);

        $response = $this->controller($source)->handle('10.20.0.50', new FeedRequest());
        $contact = simplexml_load_string($response->body)->Contact;

        self::assertSame(200, $response->status);
        self::assertSame('O\'Brien <&>', (string) $contact->LastName);
        self::assertSame('Mobile', (string) $contact->Phone['type']);
        self::assertSame('1001', (string) $contact->Phone->phonenumber);
        self::assertSame('0', (string) $contact->Phone->accountindex);
        self::assertSame('Engines', (string) $contact->Company);
    }

    public function testRecordsOnlyAllowedPhones(): void
    {
        $controller = $this->controller($this->createStub(ContactSource::class));
        $controller->handle('10.20.0.2', new FeedRequest(phone: 'intruder'));
        self::assertSame([], $this->clients->recent());

        $controller->handle('10.20.0.50', new FeedRequest(phone: 'reception'));
        self::assertSame([['ip' => '10.20.0.50', 'name' => 'reception', 'seen' => 100]], $this->clients->recent());
    }

    public function testAnEmptyBookIsStillValidXml(): void
    {
        self::assertSame('AddressBook', simplexml_load_string((new GrandstreamFormatter())->format([]))->getName());
    }

    public function testLogsFailuresWithoutLeakingThem(): void
    {
        $source = $this->createStub(ContactSource::class);
        $source->method('contactsIn')->willThrowException(new RuntimeException('database gone'));

        $response = $this->controller($source)->handle('10.20.0.50', new FeedRequest());

        self::assertSame(500, $response->status);
        self::assertStringNotContainsString('database gone', $response->body);
        self::assertStringContainsString('database gone', $this->logged[0]);
    }
}
