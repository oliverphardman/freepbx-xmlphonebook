<?php

namespace FreePBX\modules\Xmlphonebook\Feed;

use FreePBX\modules\Xmlphonebook\Contact\Contact;

interface PhonebookFormatter
{
    /** @param list<Contact> $contacts */
    public function format(array $contacts): string;
}
