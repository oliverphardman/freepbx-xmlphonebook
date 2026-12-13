<?php

namespace FreePBX\modules\Xmlphonebook\Feed;

use FreePBX\modules\Xmlphonebook\Contact\ContactSource;

final class LivePhonebookBuilder implements PhonebookBuilder
{
    public function __construct(
        private readonly ContactSource $contacts,
        private readonly PhonebookFormatter $formatter,
    ) {
    }

    public function build(array $groupIds): string
    {
        return $this->formatter->format($this->contacts->contactsIn($groupIds));
    }
}
