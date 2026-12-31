<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Safety;

/**
 * Reads a setting Magento encrypted, with the project's own key. Nothing read here is printed or saved.
 */
class SecretReader
{
    /** The only format Magento writes since 2.4.0: key number, 3, then nonce and ciphertext. */
    private const CURRENT = '#^(\\d+):3:([A-Za-z0-9+/=]+)$#';

    private const ENCRYPTED = '#^\\d+:[0-3]:\\S+$#';

    private const ENCODED_KEY = 'base64';

    public function isEncrypted(string $value): bool
    {
        return preg_match(self::ENCRYPTED, $value) === 1;
    }

    /**
     * @param string $value
     * @param string[] $keys The keys of env.php, oldest first.
     * @return string|null Null when the value is in an old format or no key opens it.
     */
    public function read(string $value, array $keys): ?string
    {
        if (preg_match(self::CURRENT, $value, $match) !== 1 || !isset($keys[(int) $match[1]])) {
            return null;
        }

        $key = $keys[(int) $match[1]];
        if (str_starts_with($key, self::ENCODED_KEY)) {
            $key = (string) base64_decode(substr($key, strlen(self::ENCODED_KEY)));
        }

        $data = (string) base64_decode($match[2]);
        $length = SODIUM_CRYPTO_AEAD_CHACHA20POLY1305_IETF_NPUBBYTES;
        if (strlen($key) !== SODIUM_CRYPTO_AEAD_CHACHA20POLY1305_IETF_KEYBYTES || strlen($data) <= $length) {
            return null;
        }

        $nonce = substr($data, 0, $length);
        $plain = sodium_crypto_aead_chacha20poly1305_ietf_decrypt(substr($data, $length), $nonce, $nonce, $key);

        return $plain === false ? null : trim($plain);
    }
}
