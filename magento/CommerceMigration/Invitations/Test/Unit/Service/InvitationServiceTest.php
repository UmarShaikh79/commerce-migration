<?php
/**
 * @package CommerceMigration_Invitations
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Invitations\Test\Unit\Service;

use CommerceMigration\Invitations\Exception\InvitationException;
use CommerceMigration\Invitations\Model\Config;
use CommerceMigration\Invitations\Model\ResourceModel\Invitations;
use CommerceMigration\Invitations\Service\InvitationService;
use CommerceMigration\Invitations\Service\Mailer;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Framework\Math\Random;
use Magento\Framework\Url;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Framework\Validator\EmailAddress;
use PHPUnit\Framework\TestCase;

/**
 * Who may be invited.
 */
class InvitationServiceTest extends TestCase
{
    /**
     * @return void
     */
    public function testMoreThanTheLimitIsRefused(): void
    {
        $config = $this->createMock(Config::class);
        $config->method('isEnabled')->willReturn(true);
        $config->method('maxPerSend')->willReturn(1);
        $invitations = $this->createMock(Invitations::class);
        $invitations->expects($this->never())->method('insert');
        $service = new InvitationService(
            $config,
            $invitations,
            $this->createMock(Mailer::class),
            $this->createMock(CustomerRepositoryInterface::class),
            $this->createMock(Random::class),
            $this->createMock(Url::class),
            $this->createMock(EmailAddress::class),
            $this->createStub(\Magento\Framework\Event\ManagerInterface::class),
            $this->createStub(StoreManagerInterface::class)
        );
        $this->expectException(InvitationException::class);

        $service->invite($this->createMock(CustomerInterface::class), 'a@example.com, b@example.com', '', 1);
    }

    /**
     * @return void
     */
    public function testAClosedInvitationIsNotCancelledOrSentAgain(): void
    {
        $invitations = $this->createMock(Invitations::class);
        $invitations->method('find')->willReturn(['status' => 'accepted']);
        $invitations->expects($this->never())->method('update');
        $mailer = $this->createMock(Mailer::class);
        $mailer->expects($this->never())->method('send');
        $service = new InvitationService(
            $this->createStub(Config::class),
            $invitations,
            $mailer,
            $this->createStub(CustomerRepositoryInterface::class),
            $this->createStub(Random::class),
            $this->createStub(Url::class),
            $this->createStub(EmailAddress::class),
            $this->createStub(\Magento\Framework\Event\ManagerInterface::class),
            $this->createStub(StoreManagerInterface::class)
        );
        $this->expectException(InvitationException::class);

        $service->resend(1);
    }
}
