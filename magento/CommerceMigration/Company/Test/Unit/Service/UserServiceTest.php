<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Test\Unit\Service;

use CommerceMigration\Company\Api\CompanyRepositoryInterface;
use CommerceMigration\Company\Data\UserInput;
use CommerceMigration\Company\Exception\MembershipException;
use CommerceMigration\Company\Model\ResourceModel\Account;
use CommerceMigration\Company\Model\ResourceModel\Member;
use CommerceMigration\Company\Service\AccountService;
use CommerceMigration\Company\Service\Invitation;
use CommerceMigration\Company\Service\Mailer;
use CommerceMigration\Company\Service\MemberService;
use CommerceMigration\Company\Service\StructureService;
use CommerceMigration\Company\Service\SubtreeService;
use CommerceMigration\Company\Service\UserService;
use Magento\Customer\Api\AccountManagementInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\CustomerInterfaceFactory;
use PHPUnit\Framework\TestCase;

/**
 * A member of a company is not invited, and an invitation works only for the customer it names.
 */
class UserServiceTest extends TestCase
{
    public function testMemberOfACompanyIsNotInvited(): void
    {
        $accounts = $this->createMock(AccountService::class);
        $accounts->method('findCustomer')->willReturn(9);
        $members = $this->createMock(Member::class);
        $members->method('find')->willReturn(['company_id' => 4]);
        $mailer = $this->createMock(Mailer::class);
        $mailer->expects(self::never())->method('send');

        $this->expectException(MembershipException::class);
        $this->service($accounts, $members, $mailer, $this->createMock(Invitation::class))
            ->add(5, new UserInput('a@example.com', 'A', 'B', '', '', 0), 1);
    }

    public function testInvitationOfAnotherCustomerIsRefused(): void
    {
        $invitation = $this->createMock(Invitation::class);
        $invitation->method('read')->willReturn(['customer' => 9, 'company' => 3]);
        $members = $this->createMock(Member::class);
        $members->expects(self::never())->method('setDetails');

        $this->expectException(MembershipException::class);
        $accounts = $this->createMock(AccountService::class);
        $this->service($accounts, $members, $this->createMock(Mailer::class), $invitation)
            ->accept(5, 'code');
    }

    private function service(
        AccountService $accounts,
        Member $members,
        Mailer $mailer,
        Invitation $invitation
    ): UserService {
        return new UserService(
            $accounts,
            $this->createMock(SubtreeService::class),
            $this->createMock(MemberService::class),
            $this->createMock(StructureService::class),
            $members,
            $this->createMock(Account::class),
            $this->createMock(CompanyRepositoryInterface::class),
            $this->createMock(CustomerRepositoryInterface::class),
            $this->getMockBuilder(CustomerInterfaceFactory::class)->disableOriginalConstructor()->getMock(),
            $this->createMock(AccountManagementInterface::class),
            $invitation,
            $mailer
        );
    }
}
