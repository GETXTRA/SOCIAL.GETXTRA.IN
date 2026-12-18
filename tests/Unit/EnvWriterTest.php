<?php

namespace Tests\Unit;

use App\Support\EnvWriter;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class EnvWriterTest extends TestCase
{
    private string $path;

    protected function setUp(): void
    {
        $this->path = tempnam(sys_get_temp_dir(), 'env');
        file_put_contents($this->path, "APP_NAME=SocialXTRA\nDB_PASSWORD=\n");
    }

    protected function tearDown(): void
    {
        @unlink($this->path);
    }

    public function test_updates_existing_and_appends_new_keys(): void
    {
        (new EnvWriter($this->path))->set(['DB_PASSWORD' => 'secret', 'APP_INSTALLED' => true]);

        $env = file_get_contents($this->path);
        $this->assertStringContainsString("DB_PASSWORD=secret\n", $env);
        $this->assertStringContainsString("APP_INSTALLED=true\n", $env);
        $this->assertStringContainsString("APP_NAME=SocialXTRA\n", $env);
    }

    public function test_quotes_special_characters_and_strips_newlines(): void
    {
        (new EnvWriter($this->path))->set(['DB_PASSWORD' => "p@ss w\$rd\"#\nINJECTED=1"]);

        $env = file_get_contents($this->path);
        $this->assertStringContainsString('DB_PASSWORD="p@ss w\$rd\"#INJECTED=1"', $env);
        $this->assertDoesNotMatchRegularExpression('/^INJECTED=/m', $env);
    }

    public function test_rejects_invalid_keys(): void
    {
        $this->expectException(RuntimeException::class);

        (new EnvWriter($this->path))->set(['bad-key' => 'x']);
    }
}
