<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Test\Unit\Service;

use CommerceMigration\Company\Api\CompanyRepositoryInterface;
use CommerceMigration\Company\Api\Data\CompanyInterface;
use CommerceMigration\CompanyCredit\Exception\CreditException;
use CommerceMigration\CompanyCredit\Model\ResourceModel\Credit as CreditResource;
use CommerceMigration\CompanyCredit\Service\CompanyResolver;
use CommerceMigration\CompanyCredit\Service\CreditService;
use CommerceMigration\CompanyCredit\Service\OrderCreditService;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Payment;
use PHPUnit\Framework\TestCase;

class OrderCreditServiceTest extends TestCase
{
    public function testRefundIsRefusedForARejectedCompany(): void
    {
        $credits = $this->createMock(CreditService::class);
        $credits->expects(self::never())->method('apply');

        $this->expectException(CreditException::class);
        $this->service($credits, 2)->refund($this->order(), 10.0);
    }

    public function testRefundReachesABlockedCompany(): void
    {
        $credits = $this->createMock(CreditService::class);
        $credits->expects(self::once())->method('apply');

        $this->service($credits, 3)->refund($this->order(), 10.0);
    }

    public function testCancelKeepsTheChargeOfARejectedCompany(): void
    {
        $credits = $this->createMock(CreditService::class);
        $credits->expects(self::never())->method('apply');

        self::assertFalse($this->service($credits, 2)->cancel($this->order()));
    }

    private function order(): Order
    {
        $payment = $this->createMock(Payment::class);
        $payment->method('getAdditionalInformation')->willReturn(3);
        $order = $this->createMock(Order::class);
        $order->method('getPayment')->willReturn($payment);

        return $order;
    }

    private function service(CreditService $credits, int $status): OrderCreditService
    {
        $company = $this->createMock(CompanyInterface::class);
        $company->method('getStatus')->willReturn($status);
        $companies = $this->createMock(CompanyRepositoryInterface::class);
        $companies->method('get')->willReturn($company);

        return new OrderCreditService(
            $this->createMock(CompanyResolver::class),
            $credits,
            $this->createMock(CreditResource::class),
            $companies
        );
    }
}
