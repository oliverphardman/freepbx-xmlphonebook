<?php

namespace FreePBX\modules\Xmlphonebook\Contact;

final class Contact
{
    /** @param non-empty-list<PhoneNumber> $numbers */
    public function __construct(
        public readonly string $firstName,
        public readonly string $lastName,
        public readonly string $company,
        public readonly array $numbers,
        public readonly string $displayName = '',
        public readonly ?int $photoId = null,
    ) {
    }
}
