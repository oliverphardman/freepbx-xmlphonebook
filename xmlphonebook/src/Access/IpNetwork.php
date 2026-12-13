<?php

namespace FreePBX\modules\Xmlphonebook\Access;

use InvalidArgumentException;

final class IpNetwork
{
    private const IPV4_MAPPED_PREFIX = "\0\0\0\0\0\0\0\0\0\0\xff\xff";

    private function __construct(
        private readonly string $address,
        private readonly int $prefix,
    ) {
    }

    public static function fromString(string $value): self
    {
        [$ip, $prefix] = array_pad(explode('/', trim($value), 2), 2, null);
        $address = self::pack($ip)
            ?? throw new InvalidArgumentException(sprintf('"%s" is not a valid IP address.', $ip));
        $bits = strlen($address) * 8;

        if ($prefix === null) {
            return new self($address, $bits);
        }
        if (!ctype_digit($prefix) || (int) $prefix > $bits) {
            throw new InvalidArgumentException(sprintf('The prefix length must be between 0 and %d.', $bits));
        }

        $network = new self($address, (int) $prefix);
        $base = $address & $network->mask();
        if ($base !== $address) {
            throw new InvalidArgumentException(sprintf(
                '"%s" has host bits set. Did you mean %s/%d?',
                $value,
                inet_ntop($base),
                $network->prefix,
            ));
        }

        return $network;
    }

    public function contains(string $ip): bool
    {
        $address = self::pack($ip);

        return $address !== null
            && strlen($address) === strlen($this->address)
            && ($address & $this->mask()) === $this->address;
    }

    public function coversEveryAddress(): bool
    {
        return $this->prefix === 0;
    }

    public function __toString(): string
    {
        $ip = inet_ntop($this->address);

        return $this->prefix === strlen($this->address) * 8 ? $ip : "$ip/$this->prefix";
    }

    private function mask(): string
    {
        $bits = str_repeat('1', $this->prefix) . str_repeat('0', strlen($this->address) * 8 - $this->prefix);

        return implode('', array_map(static fn (string $byte): string => chr(bindec($byte)), str_split($bits, 8)));
    }

    private static function pack(string $ip): ?string
    {
        if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return null;
        }
        $packed = inet_pton($ip);

        return str_starts_with($packed, self::IPV4_MAPPED_PREFIX) ? substr($packed, 12) : $packed;
    }
}
