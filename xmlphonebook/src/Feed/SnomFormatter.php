<?php

namespace FreePBX\modules\Xmlphonebook\Feed;

use XMLWriter;

final class SnomFormatter extends XmlFormatter
{
    protected function rootElement(): string
    {
        return 'SnomIPPhoneDirectory';
    }

    protected function writeBody(XMLWriter $xml, array $contacts): void
    {
        foreach ($this->singleNumberEntries($contacts) as [$name, $number]) {
            $this->writeDirectoryEntry($xml, $name, $number);
        }
    }
}
