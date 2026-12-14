<?php

use FreePBX\modules\Xmlphonebook\Client\ClientLog;
use FreePBX\modules\Xmlphonebook\Contact\ContactSource;
use FreePBX\modules\Xmlphonebook\Feed\CachedPhonebookBuilder;
use FreePBX\modules\Xmlphonebook\Feed\PhonebookBuilder;
use FreePBX\modules\Xmlphonebook\Contact\ContactOrder;
use FreePBX\modules\Xmlphonebook\Settings;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CacheAndClientTest extends TestCase
{
    private int $now = 1000;

    private int $builds = 0;

    private array $groups = [1 => 'Staff', 2 => 'Google'];

    private function cached(string $variant = 'grandstream', ?ArrayStore $store = null): CachedPhonebookBuilder
    {
        $live = $this->createStub(PhonebookBuilder::class);
        $live->method('build')->willReturnCallback(fn (array $ids): string => implode(',', $ids) . '#' . ++$this->builds);
        $contacts = $this->createStub(ContactSource::class);
        $contacts->method('availableGroups')->willReturnCallback(fn (): array => $this->groups);

        return new CachedPhonebookBuilder($live, $contacts, $store ?? new ArrayStore(), 5, $variant, fn (): int => $this->now);
    }

    public function testServesTheCachedCopyUntilItExpires(): void
    {
        $builder = $this->cached();
        self::assertSame('1,2#1', $builder->build([2, 1]));

        $this->now += 299;
        self::assertSame('1,2#1', $builder->build([1, 2]));

        $this->now += 1;
        self::assertSame('1,2#2', $builder->build([1, 2]));
    }

    public function testCachesEachGroupSetAndDropsGroupsNoLongerShared(): void
    {
        $builder = $this->cached();
        self::assertSame('1#1', $builder->build([1]));
        self::assertSame('1,2#2', $builder->build([1, 2]));

        unset($this->groups[2]);
        self::assertSame('1#1', $builder->build([1, 2]));
    }

    public function testCachesEachFormatSeparatelyAndDropsExpiredCopies(): void
    {
        $store = new ArrayStore();
        self::assertSame('1#1', $this->cached('grandstream', $store)->build([1]));
        self::assertSame('1#2', $this->cached('yealink', $store)->build([1]));

        $this->now += 300;
        $this->cached('snom', $store)->build([1]);
        self::assertCount(1, $store->all(CachedPhonebookBuilder::BUCKET));
    }

    public function testCacheIsOffByDefault(): void
    {
        self::assertSame(0, (new Settings(new ArrayStore()))->cacheMinutes());
    }

    public function testStoresAValidCacheLifetime(): void
    {
        $settings = new Settings(new ArrayStore());
        $settings->setCacheMinutes('15');

        self::assertSame(15, $settings->cacheMinutes());
    }

    public static function invalidLifetimes(): array
    {
        return [[''], ['-1'], ['1.5'], ['1441'], ['ten']];
    }

    #[DataProvider('invalidLifetimes')]
    public function testRejectsInvalidCacheLifetimes(string $value): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new Settings(new ArrayStore()))->setCacheMinutes($value);
    }

    public function testContactOrderDefaultsToDisplayNameAndCanBeChanged(): void
    {
        $settings = new Settings(new ArrayStore());

        self::assertSame(ContactOrder::DisplayName, $settings->contactOrder());
        $settings->setContactOrder('original');
        self::assertSame(ContactOrder::Original, $settings->contactOrder());

        $this->expectException(InvalidArgumentException::class);
        $settings->setContactOrder('random');
    }

    public function testKeepsOneEntryPerAddressMostRecentFirst(): void
    {
        $log = new ClientLog(new ArrayStore(), fn (): int => ++$this->now);
        foreach (['10.0.0.1', '10.0.0.2', '10.0.0.1'] as $ip) {
            $log->record($ip);
        }

        self::assertSame(
            [['ip' => '10.0.0.1', 'seen' => 1003], ['ip' => '10.0.0.2', 'seen' => 1002]],
            $log->recent(),
        );
    }

    public function testForgetsTheOldestPhonesBeyondTheLimit(): void
    {
        $log = new ClientLog(new ArrayStore(), fn (): int => ++$this->now);
        for ($i = 0; $i <= 200; $i++) {
            $log->record("10.0.1.$i");
        }

        self::assertCount(200, $log->recent());
        self::assertNotContains('10.0.1.0', array_column($log->recent(), 'ip'));
    }
}
