<?php

use FreePBX\modules\Xmlphonebook\Access\IpNetwork;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class IpNetworkTest extends TestCase
{
    public static function membership(): array
    {
        return [
            'exact host' => ['10.20.0.50', '10.20.0.50', true],
            'other host' => ['10.20.0.50', '10.20.0.51', false],
            'inside subnet' => ['10.20.0.0/24', '10.20.0.250', true],
            'outside subnet' => ['10.20.0.0/24', '10.20.1.1', false],
            'partial byte inside' => ['10.0.0.128/25', '10.0.0.200', true],
            'partial byte outside' => ['10.0.0.128/25', '10.0.0.127', false],
            'IPv4-mapped client' => ['10.20.0.50', '::ffff:10.20.0.50', true],
            'IPv6 subnet' => ['fd00::/8', 'fd12::1', true],
            'family mismatch' => ['10.20.0.0/24', 'fd12::1', false],
            'garbage client' => ['10.20.0.0/24', 'unknown', false],
            'every IPv4 address' => ['0.0.0.0/0', '203.0.113.9', true],
            'every IPv6 address' => ['::/0', '2001:db8::1', true],
            'every IPv4 excludes IPv6' => ['0.0.0.0/0', '2001:db8::1', false],
            'every IPv4 excludes garbage' => ['0.0.0.0/0', 'unknown', false],
        ];
    }

    #[DataProvider('membership')]
    public function testContains(string $network, string $ip, bool $expected): void
    {
        self::assertSame($expected, IpNetwork::fromString($network)->contains($ip));
    }

    public static function invalid(): array
    {
        return [[''], ['phone'], ['10.20.0.300'], ['10.20.0.0/33'], ['10.0.0.0/0'], ['10.0.0.0/-1'], ['10.0.0.0/x'], ['10.20.0.50/24']];
    }

    #[DataProvider('invalid')]
    public function testRejectsInvalidNetworks(string $value): void
    {
        $this->expectException(InvalidArgumentException::class);
        IpNetwork::fromString($value);
    }

    public function testKnowsWhenItCoversEveryAddress(): void
    {
        self::assertTrue(IpNetwork::fromString('0.0.0.0/0')->coversEveryAddress());
        self::assertTrue(IpNetwork::fromString('::/0')->coversEveryAddress());
        self::assertFalse(IpNetwork::fromString('0.0.0.0/1')->coversEveryAddress());
        self::assertSame('0.0.0.0/0', (string) IpNetwork::fromString('0.0.0.0/0'));
    }

    public function testNormalisesToCanonicalText(): void
    {
        self::assertSame('10.20.0.50', (string) IpNetwork::fromString(' 10.20.0.50/32 '));
        self::assertSame('10.20.0.0/24', (string) IpNetwork::fromString('10.20.0.0/24'));
    }
}
