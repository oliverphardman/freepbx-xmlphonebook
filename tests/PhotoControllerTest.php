<?php

use FreePBX\modules\Xmlphonebook\Access\AccessPolicy;
use FreePBX\modules\Xmlphonebook\Access\AccessRule;
use FreePBX\modules\Xmlphonebook\Access\RuleRepository;
use FreePBX\modules\Xmlphonebook\Contact\ContactSource;
use FreePBX\modules\Xmlphonebook\Feed\PhotoController;
use FreePBX\modules\Xmlphonebook\Feed\Response;
use PHPUnit\Framework\TestCase;

final class PhotoControllerTest extends TestCase
{
    private array $logged = [];

    private function handle(ContactSource $source, string $ip): Response
    {
        $rules = $this->createStub(RuleRepository::class);
        $rules->method('all')->willReturn([AccessRule::create(1, '10.20.0.50', '', [3])]);
        $controller = new PhotoController(new AccessPolicy($rules), $source, function (string $message): void {
            $this->logged[] = $message;
        });

        return $controller->handle($ip, 7);
    }

    public function testRefusesUnknownAddresses(): void
    {
        $source = $this->createMock(ContactSource::class);
        $source->expects(self::never())->method('photo');

        self::assertSame(403, $this->handle($source, '10.20.0.2')->status);
    }

    public function testServesAPngLimitedToTheAllowedGroups(): void
    {
        $source = $this->createMock(ContactSource::class);
        $source->expects(self::once())->method('photo')->with(7, [3])->willReturn('png');

        $response = $this->handle($source, '10.20.0.50');

        self::assertSame([200, 'image/png', 'png'], [$response->status, $response->contentType, $response->body]);
    }

    public function testUnknownPhoto(): void
    {
        $source = $this->createStub(ContactSource::class);
        $source->method('photo')->willReturn(null);

        self::assertSame(404, $this->handle($source, '10.20.0.50')->status);
    }

    public function testLogsFailuresWithoutLeakingThem(): void
    {
        $source = $this->createStub(ContactSource::class);
        $source->method('photo')->willThrowException(new RuntimeException('database gone'));

        $response = $this->handle($source, '10.20.0.50');

        self::assertSame(500, $response->status);
        self::assertStringNotContainsString('database gone', $response->body);
        self::assertStringContainsString('database gone', $this->logged[0]);
    }
}
