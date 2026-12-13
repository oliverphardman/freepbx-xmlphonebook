<?php

use FreePBX\modules\Xmlphonebook\PublicLink;
use PHPUnit\Framework\TestCase;

final class PublicLinkTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/' . uniqid('xmlphonebook', true);
        mkdir("$this->directory/public", recursive: true);
    }

    protected function tearDown(): void
    {
        foreach (['link', 'public'] as $name) {
            $path = "$this->directory/$name";
            is_dir($path) && !is_link($path) ? rmdir($path) : @unlink($path);
        }
        rmdir($this->directory);
    }

    private function link(): PublicLink
    {
        return new PublicLink("$this->directory/public", "$this->directory/link");
    }

    public function testCreatesOnceAndRemoves(): void
    {
        $this->link()->create();
        $this->link()->create();
        self::assertTrue(is_link("$this->directory/link"));

        $this->link()->remove();
        self::assertFalse(is_link("$this->directory/link"));
    }

    public function testLeavesSomethingElseAlone(): void
    {
        touch("$this->directory/link");
        $this->link()->remove();
        self::assertFileExists("$this->directory/link");

        $this->expectException(RuntimeException::class);
        $this->link()->create();
    }
}
