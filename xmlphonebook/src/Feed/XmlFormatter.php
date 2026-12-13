<?php

namespace FreePBX\modules\Xmlphonebook\Feed;

use FreePBX\modules\Xmlphonebook\Contact\Contact;
use XMLWriter;

abstract class XmlFormatter implements PhonebookFormatter
{
    private const INVALID_CHARACTERS = '/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u';

    public function format(array $contacts): string
    {
        $xml = new XMLWriter();
        $xml->openMemory();
        $xml->setIndent(true);
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElement($this->rootElement());
        $this->writeBody($xml, $contacts);
        $xml->fullEndElement();
        $xml->endDocument();

        return $xml->outputMemory();
    }

    abstract protected function rootElement(): string;

    /** @param list<Contact> $contacts */
    abstract protected function writeBody(XMLWriter $xml, array $contacts): void;

    protected function writeText(XMLWriter $xml, string $element, string $text): void
    {
        $xml->writeElement($element, preg_replace(self::INVALID_CHARACTERS, '', mb_scrub($text, 'UTF-8')));
    }

    protected function fullName(Contact $contact): string
    {
        return trim("$contact->firstName $contact->lastName");
    }

    /**
     * @param list<Contact> $contacts
     * @return list<array{string, string}> name and number, one pair per number
     */
    protected function singleNumberEntries(array $contacts): array
    {
        $entries = [];
        foreach ($contacts as $contact) {
            foreach ($contact->numbers as $number) {
                $label = count($contact->numbers) > 1 ? " ({$number->type->name})" : '';
                $entries[] = [$this->fullName($contact) . $label, $number->number];
            }
        }

        return $entries;
    }

    protected function writeDirectoryEntry(XMLWriter $xml, string $name, string ...$numbers): void
    {
        $xml->startElement('DirectoryEntry');
        $this->writeText($xml, 'Name', $name);
        foreach ($numbers as $number) {
            $xml->writeElement('Telephone', $number);
        }
        $xml->endElement();
    }
}
