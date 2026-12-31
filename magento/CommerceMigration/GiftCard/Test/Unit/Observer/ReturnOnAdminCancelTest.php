<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Test\Unit\Observer;

use CommerceMigration\GiftCard\Observer\ReturnOnAdminCancel;
use CommerceMigration\GiftCard\Service\RedemptionService;
use CommerceMigration\GiftCard\Service\StoreCreditGateway;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Sales\Model\Order;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;

class ReturnOnAdminCancelTest extends TestCase
{
    public function testACustomerGetsStoreCredit(): void
    {
        $redemption = $this->createMock(RedemptionService::class);
        $redemption->expects(self::once())->method('release')->with(self::anything(), 25.0);
        $redemption->expects(self::never())->method('giveBack');

        $this->cancel($redemption, 3, true);
    }

    public function testAGuestGetsTheMoneyBackOnTheCards(): void
    {
        $redemption = $this->createMock(RedemptionService::class);
        $redemption->expects(self::once())->method('giveBack')->with(self::anything(), 25.0);

        $this->cancel($redemption, null, true);
    }

    public function testWithoutStoreCreditTheMoneyGoesBackToTheCards(): void
    {
        $redemption = $this->createMock(RedemptionService::class);
        $redemption->expects(self::once())->method('giveBack');

        $this->cancel($redemption, 3, false);
    }

    private function cancel(RedemptionService $redemption, ?int $customerId, bool $taken): void
    {
        $data = ['base_gift_cards_amount' => 40.0, 'base_gift_cards_invoiced' => 15.0];
        $order = $this->createMock(Order::class);
        $order->method('getData')->willReturnCallback(static fn ($key) => $data[$key] ?? null);
        $order->method('getCustomerId')->willReturn($customerId);
        $gateway = $this->createMock(StoreCreditGateway::class);
        $gateway->method('credit')->willReturn($taken);
        $stores = $this->createMock(StoreManagerInterface::class);
        $stores->method('getStore')->willReturn($this->createMock(StoreInterface::class));
        $observer = new ReturnOnAdminCancel($redemption, $gateway, $stores);

        $observer->execute(new Observer(['event' => new Event(['order' => $order])]));
    }
}
