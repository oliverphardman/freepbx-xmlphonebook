<?php

namespace FreePBX\modules\Xmlphonebook\Feed;

use XMLWriter;

final class PolycomFormatter extends XmlFormatter
{
    private const MAX_NAME_BYTES = 40;

    protected function rootElement(): string
    {
        return 'directory';
    }

    protected function writeBody(XMLWriter $xml, array $contacts): void
    {
        $xml->startElement('item_list');
        $written = [];
        foreach ($contacts as $contact) {
            foreach ($contact->numbers as $number) {
                if (isset($written[$number->number])) {
                    continue;
                }
                $written[$number->number] = true;
                $xml->startElement('item');
                $this->writeText($xml, 'ln', mb_strcut($contact->lastName, 0, self::MAX_NAME_BYTES, 'UTF-8'));
                $this->writeText($xml, 'fn', mb_strcut($contact->firstName, 0, self::MAX_NAME_BYTES, 'UTF-8'));
                $xml->writeElement('ct', $number->number);
                $xml->endElement();
            }
        }
        $xml->fullEndElement();
    }
}
