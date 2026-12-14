<?php

namespace FreePBX\modules\Xmlphonebook\Feed;

use FreePBX\modules\Xmlphonebook\Contact\PhoneType;
use XMLWriter;

final class ZoiperFormatter extends XmlFormatter
{
    protected function rootElement(): string
    {
        return 'Contacts';
    }

    protected function writeBody(XMLWriter $xml, array $contacts): void
    {
        foreach ($contacts as $index => $contact) {
            $xml->startElement('Contact');
            $xml->writeAttribute('id', (string) ($index + 1));
            $xml->startElement('Name');
            $this->writeText($xml, 'First', $contact->firstName);
            $this->writeText($xml, 'Last', $contact->lastName);
            $this->writeText($xml, 'Display', $this->fullName($contact));
            $xml->endElement();
            $xml->startElement('Info');
            $this->writeText($xml, 'Company', $contact->company);
            $xml->endElement();
            foreach ($contact->numbers as $number) {
                $xml->startElement('Phone');
                $xml->writeElement('Type', $number->type === PhoneType::Home ? 'Home' : 'Work');
                $xml->writeElement('Type', $number->type === PhoneType::Mobile ? 'Cell' : 'Phone');
                $xml->writeElement('Phone', $number->number);
                $xml->endElement();
            }
            $xml->endElement();
        }
    }
}
