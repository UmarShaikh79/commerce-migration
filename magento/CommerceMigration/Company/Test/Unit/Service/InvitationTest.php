<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Test\Unit\Service;

use CommerceMigration\Company\Exception\MembershipException;
use CommerceMigration\Company\Service\Invitation;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\Serialize\Serializer\Json;
use PHPUnit\Framework\TestCase;

/**
 * The invitation code cannot be changed by whoever receives it.
 */
class InvitationTest extends TestCase
{
    public function testCodeIsReadBack(): void
    {
        $invitation = $this->invitation();

        $values = $invitation->read($invitation->code(['customer' => 7, 'company' => 3]));

        self::assertSame(7, $values['customer']);
        self::assertSame(3, $values['company']);
    }

    public function testChangedCodeIsRefused(): void
    {
        $invitation = $this->invitation();
        [, $signature] = explode('.', $invitation->code(['company' => 3]));

        $this->expectException(MembershipException::class);
        $invitation->read(base64_encode('{"company":4,"expires":9999999999}') . '.' . $signature);
    }

    private function invitation(): Invitation
    {
        $encryptor = $this->createMock(EncryptorInterface::class);
        $encryptor->method('hash')->willReturnCallback(fn (string $value) => hash('sha256', 'key' . $value));

        return new Invitation($encryptor, new Json());
    }
}
