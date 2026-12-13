<?php

namespace FreePBX\modules\Xmlphonebook\Feed;

final class FeedRequest
{
    private const MAX_PAGE = 1000;

    private const HOST_PATTERN = '/^[A-Za-z0-9.\-\[\]:]{1,255}$/D';

    public function __construct(
        public readonly PhonebookFormat $format = PhonebookFormat::Grandstream,
        public readonly int $page = 1,
        public readonly string $url = '',
        public readonly mixed $phone = null,
    ) {
    }

    public static function fromGlobals(array $query, array $server): ?self
    {
        $name = $query['format'] ?? '';
        $format = $name === '' ? PhonebookFormat::Grandstream : PhonebookFormat::tryFrom(is_string($name) ? $name : '');
        if ($format === null) {
            return null;
        }
        $page = filter_var($query['page'] ?? 1, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => self::MAX_PAGE, 'default' => 1],
        ]);
        $host = (string) ($server['HTTP_HOST'] ?? '');
        if (preg_match(self::HOST_PATTERN, $host) !== 1) {
            $host = "{$server['SERVER_ADDR']}:{$server['SERVER_PORT']}";
        }
        $scheme = empty($server['HTTPS']) || $server['HTTPS'] === 'off' ? 'http' : 'https';
        $url = "$scheme://$host/xmlphonebook/phonebook_{$format->value}.xml";

        return new self($format, $page, $url, $query['phone'] ?? null);
    }

    public function formatter(): PhonebookFormatter
    {
        return match ($this->format) {
            PhonebookFormat::Grandstream => new GrandstreamFormatter(),
            PhonebookFormat::Yealink => new YealinkFormatter(),
            PhonebookFormat::Cisco => new CiscoFormatter($this->page, $this->pageUrl(...)),
            PhonebookFormat::Snom => new SnomFormatter(),
            PhonebookFormat::Polycom => new PolycomFormatter(),
        };
    }

    public function variant(): string
    {
        return $this->format === PhonebookFormat::Cisco
            ? "{$this->format->value}|{$this->pageUrl($this->page)}"
            : $this->format->value;
    }

    private function pageUrl(int $page): string
    {
        $query = ['page' => $page];
        if (is_string($this->phone)) {
            $query['phone'] = $this->phone;
        }

        return "$this->url?" . http_build_query($query);
    }
}
