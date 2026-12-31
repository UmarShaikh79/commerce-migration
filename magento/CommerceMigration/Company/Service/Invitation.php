<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Service;

use CommerceMigration\Company\Exception\MembershipException;
use Magento\Framework\Encryption\Encryptor;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\Serialize\Serializer\Json;

/**
 * The signed code of an invitation sent to an existing customer. It names who was invited, where to and until when,
 * so nothing has to be stored.
 */
class Invitation
{
    private const DAYS = 7;

    /** @var EncryptorInterface */
    private EncryptorInterface $encryptor;

    /** @var Json */
    private Json $json;

    /**
     * Constructor.
     *
     * @param EncryptorInterface $encryptor
     * @param Json $json
     */
    public function __construct(
        EncryptorInterface $encryptor,
        Json $json
    ) {
        $this->encryptor = $encryptor;
        $this->json = $json;
    }

    /**
     * Code the invitation.
     *
     * @param array<string,int|string> $values
     * @return string Safe to put in an address.
     */
    public function code(array $values): string
    {
        $values['expires'] = time() + self::DAYS * 86400;
        $payload = rtrim(strtr(base64_encode((string) $this->json->serialize($values)), '+/', '-_'), '=');

        return $payload . '.' . $this->sign($payload);
    }

    /**
     * Read the invitation.
     *
     * @param string $code
     * @return array<string, mixed>
     * @throws MembershipException
     */
    public function read(string $code): array
    {
        [$payload, $signature] = array_pad(explode('.', $code, 2), 2, '');
        if (!hash_equals($this->sign($payload), $signature)) {
            throw new MembershipException(__('The invitation is not valid.'));
        }

        // The signature was checked first, so this decodes only what the store itself encoded.
        // phpcs:ignore Magento2.Functions.DiscouragedFunction
        $values = (array) $this->json->unserialize((string) base64_decode(strtr($payload, '-_', '+/')));
        if ((int) ($values['expires'] ?? 0) < time()) {
            throw new MembershipException(__('The invitation has expired.'));
        }

        return $values;
    }

    /**
     * Sign the invitation.
     *
     * @param string $payload
     * @return string
     */
    private function sign(string $payload): string
    {
        return $this->encryptor->hash('company-invitation:' . $payload, Encryptor::HASH_VERSION_SHA256);
    }
}
