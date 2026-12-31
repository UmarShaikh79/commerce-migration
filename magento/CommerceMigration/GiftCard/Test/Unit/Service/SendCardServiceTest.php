<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Test\Unit\Service;

use CommerceMigration\GiftCard\Model\Account;
use CommerceMigration\GiftCard\Service\AccountReader;
use CommerceMigration\GiftCard\Service\BalanceService;
use CommerceMigration\GiftCard\Service\CardMailer;
use CommerceMigration\GiftCard\Service\SendCardService;
use Magento\Framework\Validator\EmailAddress;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;

class SendCardServiceTest extends TestCase
{
    public function testAnInactiveCardIsNotSent(): void
    {
        $account = $this->createStub(Account::class);
        $account->method('getStatus')->willReturn(0);
        $reader = $this->createStub(AccountReader::class);
        $reader->method('get')->willReturn($account);
        $mailer = $this->createMock(CardMailer::class);
        $mailer->expects(self::never())->method('sendAccount');
        $email = $this->createStub(EmailAddress::class);
        $email->method('isValid')->willReturn(true);

        $service = new SendCardService(
            $reader,
            $mailer,
            $this->createStub(StoreManagerInterface::class),
            $email,
            $this->createStub(BalanceService::class)
        );

        self::assertFalse($service->send(1, 'someone@example.com', 'Someone'));
    }

    public function testTheChosenStoreViewSendsTheEmail(): void
    {
        $account = $this->createStub(Account::class);
        $account->method('getStatus')->willReturn(1);
        $account->method('getCode')->willReturn('CODE');
        $account->method('getBalance')->willReturn(5.0);
        $reader = $this->createStub(AccountReader::class);
        $reader->method('get')->willReturn($account);
        $mailer = $this->createMock(CardMailer::class);
        $mailer->expects(self::once())->method('sendAccount')
            ->with('someone@example.com', 'Someone', 'CODE', 5.0, 3)
            ->willReturn(true);
        $email = $this->createStub(EmailAddress::class);
        $email->method('isValid')->willReturn(true);
        $stores = $this->createMock(StoreManagerInterface::class);
        $stores->expects(self::never())->method('getWebsite');

        $service = new SendCardService($reader, $mailer, $stores, $email, $this->createStub(BalanceService::class));

        self::assertTrue($service->send(1, 'someone@example.com', 'Someone', 3));
    }
}
