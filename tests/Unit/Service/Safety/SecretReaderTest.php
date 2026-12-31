<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Safety;

use CommerceMigration\Service\Safety\SecretReader;
use PHPUnit\Framework\TestCase;

/**
 * Magento's current format opens with its key, and everything else stays unread.
 */
class SecretReaderTest extends TestCase
{
    public function testReadsPlainAndEncodedKeys(): void
    {
        $key = str_repeat('k', 32);
        $reader = new SecretReader();

        self::assertSame('a secret', $reader->read($this->encrypt('a secret', $key), [$key]));
        self::assertSame('a secret', $reader->read($this->encrypt('a secret', $key), ['base64' . base64_encode($key)]));
    }

    public function testWrongKeyOrOldFormatStaysUnread(): void
    {
        $reader = new SecretReader();
        $value = $this->encrypt('a secret', str_repeat('k', 32));

        self::assertNull($reader->read($value, [str_repeat('x', 32)]));
        self::assertNull($reader->read('0:2:aWY=:ZGF0YQ==', [str_repeat('k', 32)]));
        self::assertTrue($reader->isEncrypted('0:2:aWY=:ZGF0YQ=='));
        self::assertFalse($reader->isEncrypted('https://erp.example.com'));
    }

    private function encrypt(string $plain, string $key): string
    {
        $nonce = random_bytes(SODIUM_CRYPTO_AEAD_CHACHA20POLY1305_IETF_NPUBBYTES);

        return '0:3:' . base64_encode($nonce . sodium_crypto_aead_chacha20poly1305_ietf_encrypt($plain, $nonce, $nonce, $key));
    }
}
