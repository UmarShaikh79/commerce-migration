<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Test\Unit\Service;

use CommerceMigration\Company\Model\ResourceModel\CustomerAccount;
use CommerceMigration\Company\Service\AdministratorAccount;
use Magento\Customer\Api\AccountManagementInterface;
use Magento\Customer\Api\Data\CustomerInterfaceFactory;
use PHPUnit\Framework\TestCase;

/**
 * An account is created only for an unknown email with both names.
 */
class AdministratorAccountTest extends TestCase
{
    public function testExistingCustomerIsNotCreatedAgain(): void
    {
        $this->service(7)->ensure(['administrator_email' => 'a@example.com', 'administrator_firstname' => 'A',
            'administrator_lastname' => 'B', 'website_id' => 1]);
    }

    public function testNamesAreNeeded(): void
    {
        $this->service(0)->ensure(['administrator_email' => 'a@example.com', 'website_id' => 1]);
    }

    private function service(int $existing): AdministratorAccount
    {
        $accounts = $this->createMock(CustomerAccount::class);
        $accounts->method('findId')->willReturn($existing);
        $management = $this->createMock(AccountManagementInterface::class);
        $management->expects(self::never())->method('createAccount');

        return new AdministratorAccount(
            $accounts,
            $this->getMockBuilder(CustomerInterfaceFactory::class)->disableOriginalConstructor()->getMock(),
            $management
        );
    }
}
