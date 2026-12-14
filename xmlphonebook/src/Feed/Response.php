<?php

namespace FreePBX\modules\Xmlphonebook\Feed;

final class Response
{
    public function __construct(
        public readonly int $status,
        public readonly string $contentType,
        public readonly string $body,
    ) {
    }

    public static function xml(string $body): self
    {
        return new self(200, 'text/xml; charset=UTF-8', $body);
    }

    public static function png(string $body): self
    {
        return new self(200, 'image/png', $body);
    }

    public static function error(int $status, string $message): self
    {
        return new self($status, 'text/plain; charset=UTF-8', $message);
    }

    public function send(): void
    {
        http_response_code($this->status);
        header("Content-Type: $this->contentType");
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        echo $this->body;
    }
}
