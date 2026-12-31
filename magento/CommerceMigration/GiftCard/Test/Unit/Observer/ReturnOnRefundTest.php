<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Test\Unit\Observer;

use CommerceMigration\GiftCard\Observer\ReturnOnRefund;
use CommerceMigration\GiftCard\Service\RedemptionService;
use CommerceMigration\GiftCard\Service\StoreCreditGateway;
use Magento\Framework\DataObject;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Creditmemo;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;

class ReturnOnRefundTest extends TestCase
{
    public function testCardMoneySentToStoreCreditIsCountedOnOrderAndCreditmemo(): void
    {
        [$order, $creditmemo] = $this->refund(3, true);

        self::assertSame(40.0, $order['customer_bal_total_refunded']);
        self::assertSame(30.0, $order['bs_customer_bal_total_refunded']);
        self::assertSame(30.0, $creditmemo['customer_bal_total_refunded']);
    }

    public function testMoneyThatGoesBackToTheCardsIsNotCountedAsStoreCredit(): void
    {
        [$order] = $this->refund(null, true);

        self::assertSame(10.0, $order['customer_bal_total_refunded']);
        self::assertArrayNotHasKey('bs_customer_bal_total_refunded', $order);
    }

    private function refund(?int $customerId, bool $taken): array
    {
        $order = new DataObject(['customer_bal_total_refunded' => 10.0]);
        $creditmemo = new DataObject(['base_gift_cards_amount' => 30.0, 'gift_cards_amount' => 30.0]);
        $orderModel = $this->fake(Order::class, $order);
        $orderModel->method('getCustomerId')->willReturn($customerId);
        $memoModel = $this->fake(Creditmemo::class, $creditmemo);
        $memoModel->method('getOrder')->willReturn($orderModel);
        $gateway = $this->createMock(StoreCreditGateway::class);
        $gateway->method('credit')->willReturn($taken);
        $redemption = $this->createMock(RedemptionService::class);
        $redemption->method('release')->willReturn([]);
        $redemption->method('giveBack')->willReturn([]);
        $stores = $this->createMock(StoreManagerInterface::class);
        $stores->method('getStore')->willReturn($this->createMock(StoreInterface::class));
        $observer = new ReturnOnRefund($redemption, $gateway, $stores);

        $observer->execute(new Observer(['event' => new Event(['creditmemo' => $memoModel])]));

        return [$order->getData(), $creditmemo->getData()];
    }

    private function fake(string $class, DataObject $data)
    {
        $model = $this->createMock($class);
        $model->method('getData')->willReturnCallback(static fn ($key) => $data->getData($key));
        $model->method('setData')->willReturnCallback(static function ($key, $value) use ($data, $model) {
            $data->setData($key, $value);

            return $model;
        });

        return $model;
    }
}
