<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Test\Unit\Service;

use CommerceMigration\Company\Model\ResourceModel\Account;
use CommerceMigration\Company\Model\ResourceModel\Member;
use CommerceMigration\Company\Service\MethodFilter;
use Magento\Framework\App\Config\ScopeConfigInterface;
use PHPUnit\Framework\TestCase;

/**
 * Which methods a company may use.
 */
class MethodFilterTest extends TestCase
{
    /**
     * @return void
     */
    public function testCompanyListLimits(): void
    {
        $filter = $this->filter(['applicable_payment_method' => 2, 'available_payment_methods' => 'checkmo,cash']);

        $this->assertTrue($filter->isAllowed('payment', 5, 'checkmo'));
        $this->assertFalse($filter->isAllowed('payment', 5, 'paypal'));
    }

    /**
     * @return void
     */
    public function testAllMethodsChoiceAndOutsiders(): void
    {
        $this->assertTrue($this->filter(['applicable_payment_method' => 1])->isAllowed('payment', 5, 'paypal'));
        $this->assertTrue($this->filter([])->isAllowed('payment', 0, 'paypal'));
    }

    /**
     * @param array<string,mixed> $row
     * @return MethodFilter
     */
    private function filter(array $row): MethodFilter
    {
        $members = $this->createMock(Member::class);
        $members->method('find')->willReturn(['company_id' => 9]);
        $accounts = $this->createMock(Account::class);
        $accounts->method('methods')->willReturn($row);

        return new MethodFilter($members, $accounts, $this->createMock(ScopeConfigInterface::class));
    }
}
