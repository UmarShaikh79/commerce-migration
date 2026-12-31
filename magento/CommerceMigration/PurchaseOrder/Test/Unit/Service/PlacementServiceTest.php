<?php
/**
 * @package CommerceMigration_PurchaseOrder
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\PurchaseOrder\Test\Unit\Service;

use CommerceMigration\PurchaseOrder\Exception\PurchaseOrderException;
use CommerceMigration\PurchaseOrder\Model\ResourceModel\Orders;
use CommerceMigration\PurchaseOrder\Model\Status;
use CommerceMigration\PurchaseOrder\Service\Mailer;
use CommerceMigration\PurchaseOrder\Service\PlacementService;
use CommerceMigration\PurchaseOrder\Service\PlacingState;
use Magento\Framework\Exception\LocalizedException;
use Magento\Payment\Helper\Data as PaymentData;
use Magento\Payment\Model\MethodInterface;
use Magento\Quote\Api\CartManagementInterface;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * What happens after the last approval.
 */
class PlacementServiceTest extends TestCase
{
    public function testAnOnlinePaymentWaitsForTheBuyer(): void
    {
        $orders = $this->createMock(Orders::class);
        $orders->method('find')->willReturn(['payment_method' => 'card']);
        $orders->expects($this->once())->method('update')->with(1, ['status' => Status::PAYMENT_DUE]);
        $checkout = $this->createMock(CartManagementInterface::class);
        $checkout->expects($this->never())->method('placeOrder');

        $this->service($orders, $checkout, false)->approved(1, 2);
    }

    public function testAFailedOrderKeepsTheReason(): void
    {
        $orders = $this->createMock(Orders::class);
        $orders->method('find')->willReturn(['status' => Status::APPROVED, 'order_id' => null, 'quote_id' => 7]);
        $statuses = [];
        $orders->method('update')->willReturnCallback(function (int $id, array $values) use (&$statuses) {
            $statuses[] = $values['status'];
        });
        $orders->expects($this->once())->method('log')
            ->with(1, 'place_order_fail', 0, ['error_message' => 'Out of stock']);
        $checkout = $this->createStub(CartManagementInterface::class);
        $checkout->method('placeOrder')->willThrowException(new LocalizedException(__('Out of stock')));

        try {
            $this->service($orders, $checkout, true)->place(1, 2);
            self::fail('The failure was not passed on.');
        } catch (PurchaseOrderException $exception) {
            self::assertSame([Status::IN_PROGRESS, Status::FAILED], $statuses);
        }
    }

    private function service(Orders $orders, CartManagementInterface $checkout, bool $offline): PlacementService
    {
        $method = $this->createStub(MethodInterface::class);
        $method->method('isOffline')->willReturn($offline);
        $payments = $this->createStub(PaymentData::class);
        $payments->method('getMethodInstance')->willReturn($method);
        $carts = $this->createStub(CartRepositoryInterface::class);
        $carts->method('get')->willReturn($this->createStub(Quote::class));
        $stores = $this->createStub(StoreManagerInterface::class);
        $stores->method('getStore')->willReturn($this->createStub(StoreInterface::class));

        return new PlacementService(
            $orders,
            $carts,
            $checkout,
            $payments,
            $stores,
            new PlacingState(),
            $this->createStub(Mailer::class),
            $this->createStub(LoggerInterface::class)
        );
    }
}
