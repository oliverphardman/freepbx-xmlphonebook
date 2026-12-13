<?php

namespace FreePBX\modules\Xmlphonebook\Feed;

use Closure;
use XMLWriter;

final class CiscoFormatter extends XmlFormatter
{
    private const ENTRIES_PER_PAGE = 32;

    /** @param Closure(int): string $pageUrl */
    public function __construct(
        private readonly int $page,
        private readonly Closure $pageUrl,
    ) {
    }

    protected function rootElement(): string
    {
        return 'CiscoIPPhoneDirectory';
    }

    protected function writeBody(XMLWriter $xml, array $contacts): void
    {
        $pages = array_chunk($this->singleNumberEntries($contacts), self::ENTRIES_PER_PAGE) ?: [[]];
        $page = min($this->page, count($pages));

        $xml->writeElement('Title', 'Phone book');
        $xml->writeElement('Prompt', sprintf('Page %d of %d', $page, count($pages)));
        foreach ($pages[$page - 1] as [$name, $number]) {
            $this->writeDirectoryEntry($xml, $name, $number);
        }
        if (count($pages) === 1) {
            return;
        }

        $this->writeSoftKey($xml, 'Dial', 'SoftKey:Dial', 1);
        $this->writeSoftKey($xml, 'Exit', 'SoftKey:Exit', 2);
        if ($page < count($pages)) {
            $this->writeSoftKey($xml, 'Next', ($this->pageUrl)($page + 1), 3);
        }
        if ($page > 1) {
            $this->writeSoftKey($xml, 'Previous', ($this->pageUrl)($page - 1), 4);
        }
    }

    private function writeSoftKey(XMLWriter $xml, string $name, string $url, int $position): void
    {
        $xml->startElement('SoftKeyItem');
        $xml->writeElement('Name', $name);
        $this->writeText($xml, 'URL', $url);
        $xml->writeElement('Position', (string) $position);
        $xml->endElement();
    }
}
