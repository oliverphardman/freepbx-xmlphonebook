<?php

namespace FreePBX\modules\Xmlphonebook\Feed;

use XMLWriter;

final class GrandstreamFormatter extends XmlFormatter
{
    private const FIRST_ACCOUNT = '0';

    protected function rootElement(): string
    {
        return 'AddressBook';
    }

    protected function writeBody(XMLWriter $xml, array $contacts): void
    {
        foreach ($contacts as $contact) {
            $xml->startElement('Contact');
            $this->writeText($xml, 'FirstName', $contact->firstName);
            $this->writeText($xml, 'LastName', $contact->lastName);
            foreach ($contact->numbers as $number) {
                $xml->startElement('Phone');
                $xml->writeAttribute('type', $number->type->name);
                $xml->writeElement('phonenumber', $number->number);
                $xml->writeElement('accountindex', self::FIRST_ACCOUNT);
                $xml->endElement();
            }
            if ($contact->company !== '') {
                $this->writeText($xml, 'Company', $contact->company);
            }
            $xml->endElement();
        }
    }
}
