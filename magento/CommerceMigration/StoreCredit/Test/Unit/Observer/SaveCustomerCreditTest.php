<?php
/**
 * @package CommerceMigration_StoreCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\StoreCredit\Test\Unit\Observer;

use CommerceMigration\StoreCredit\Observer\SaveCustomerCredit;
use CommerceMigration\StoreCredit\Service\AdjustmentService;
use CommerceMigration\StoreCredit\Service\BalanceMailer;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Framework\App\Request\Http;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Framework\Message\ManagerInterface;
use PHPUnit\Framework\TestCase;

class SaveCustomerCreditTest extends TestCase
{
    public function testTheTypedAmountChangesTheBalance(): void
    {
        $adjustment = $this->createMock(AdjustmentService::class);
        $adjustment->expects(self::once())->method('adjust')->with('a@example.com', 1, '25', 'Gift');

        $this->save($adjustment, true, ['amount_delta' => '25', 'website_id' => '1', 'comment' => 'Gift']);
    }

    public function testAnAdminWithoutThePermissionChangesNothing(): void
    {
        $adjustment = $this->createMock(AdjustmentService::class);
        $adjustment->expects(self::never())->method('adjust');

        $this->save($adjustment, false, ['amount_delta' => '25']);
    }

    /**
     * @param AdjustmentService $adjustment
     * @param bool $allowed
     * @param array<string,string> $input
     * @return void
     */
    private function save(AdjustmentService $adjustment, bool $allowed, array $input): void
    {
        $request = $this->createStub(Http::class);
        $request->method('getPost')->willReturn($input);
        $customer = $this->createStub(CustomerInterface::class);
        $customer->method('getEmail')->willReturn('a@example.com');
        $authorization = $this->createStub(AuthorizationInterface::class);
        $authorization->method('isAllowed')->willReturn($allowed);

        $observer = new SaveCustomerCredit(
            $adjustment,
            $this->createStub(BalanceMailer::class),
            $authorization,
            $this->createStub(ManagerInterface::class)
        );
        $observer->execute(new Observer(['event' => new Event(['request' => $request, 'customer' => $customer])]));
    }
}
