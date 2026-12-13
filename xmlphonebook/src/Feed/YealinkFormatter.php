<?php

namespace FreePBX\modules\Xmlphonebook\Feed;

use XMLWriter;

final class YealinkFormatter extends XmlFormatter
{
    protected function rootElement(): string
    {
        return 'YealinkIPPhoneDirectory';
    }

    protected function writeBody(XMLWriter $xml, array $contacts): void
    {
        foreach ($contacts as $contact) {
            $this->writeDirectoryEntry($xml, $this->fullName($contact), ...array_column($contact->numbers, 'number'));
        }
    }
}
