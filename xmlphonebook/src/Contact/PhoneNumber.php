<?php

namespace FreePBX\modules\Xmlphonebook\Contact;

final class PhoneNumber
{
    private function __construct(
        public readonly string $number,
        public readonly PhoneType $type,
    ) {
    }

    public static function tryCreate(string $raw, PhoneType $type): ?self
    {
        $raw = trim($raw);
        if (str_starts_with($raw, '+')) {
            $raw = str_replace('(0)', '', $raw);
        }
        $number = preg_replace('/[^0-9+*#]/', '', $raw);

        return preg_match('/\d/', $number) === 1 ? new self($number, $type) : null;
    }
}
