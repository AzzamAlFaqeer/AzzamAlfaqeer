<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../bootstrap.php';

final class CsrfTest extends TestCase
{
    public function testGeneratedTokenVerifies(): void
    {
        $_SESSION = [];
        $token = generate_csrf_token();

        $this->assertSame(64, strlen($token));
        $this->assertTrue(verify_csrf_token($token));
    }

    public function testWrongOrMissingTokenIsRejected(): void
    {
        $_SESSION = [];
        generate_csrf_token();

        $this->assertFalse(verify_csrf_token('wrong'));
        $this->assertFalse(verify_csrf_token(null));
        $this->assertFalse(verify_csrf_token(''));
    }

    public function testNoSessionTokenRejectsEverything(): void
    {
        $_SESSION = [];

        $this->assertFalse(verify_csrf_token('anything'));
    }
}
