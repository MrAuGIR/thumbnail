<?php

namespace MrAuGir\Thumbnail\Tests;

use MrAuGir\Thumbnail\Security\ServeUrlSigner;
use PHPUnit\Framework\TestCase;

class ServeUrlSignerTest extends TestCase
{
    public function testSignatureIsDeterministicAndVerifies(): void
    {
        $signer = new ServeUrlSigner('secret');
        $signature = $signer->sign('cover', 'https://example.com/a.jpg');

        $this->assertNotNull($signature);
        $this->assertSame($signature, $signer->sign('cover', 'https://example.com/a.jpg'));
        $this->assertTrue($signer->verify('cover', 'https://example.com/a.jpg', $signature));
    }

    public function testSignatureIsBoundToSourceConverterAndSecret(): void
    {
        $signer = new ServeUrlSigner('secret');
        $signature = $signer->sign('cover', 'https://example.com/a.jpg');

        // Varying the source (the disk-filling attack), the converter or the key breaks it.
        $this->assertFalse($signer->verify('cover', 'https://example.com/a.jpg?x=1', $signature));
        $this->assertFalse($signer->verify('other', 'https://example.com/a.jpg', $signature));
        $this->assertFalse((new ServeUrlSigner('another'))->verify('cover', 'https://example.com/a.jpg', $signature));
    }

    public function testMissingOrForgedSignatureIsRejected(): void
    {
        $signer = new ServeUrlSigner('secret');

        $this->assertFalse($signer->verify('cover', 'https://example.com/a.jpg', null));
        $this->assertFalse($signer->verify('cover', 'https://example.com/a.jpg', ''));
        $this->assertFalse($signer->verify('cover', 'https://example.com/a.jpg', str_repeat('0', 32)));
    }

    public function testEmptySecretDisablesSigning(): void
    {
        $signer = new ServeUrlSigner('');

        $this->assertFalse($signer->isEnabled());
        $this->assertNull($signer->sign('cover', 'https://example.com/a.jpg'));
        $this->assertTrue($signer->verify('cover', 'https://example.com/a.jpg', null));
    }
}
