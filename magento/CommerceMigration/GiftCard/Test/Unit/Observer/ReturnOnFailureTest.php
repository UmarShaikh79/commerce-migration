<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Test\Unit\Observer;

use CommerceMigration\GiftCard\Observer\ReturnOnFailure;
use CommerceMigration\GiftCard\Service\RedemptionService;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Sales\Model\Order;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class ReturnOnFailureTest extends TestCase
{
    public function testOnlyTheOrderThatWasNeverStoredGivesTheMoneyBack(): void
    {
        $stored = $this->order(10);
        $failed = $this->order(null);
        $redemption = $this->createMock(RedemptionService::class);
        $redemption->expects($this->once())->method('giveBack')->with($failed, 25.0);

        $this->observer($redemption)->execute($this->event(['orders' => [$stored, $failed]]));
    }

    public function testASecondSignalDoesNotReturnTheMoneyTwice(): void
    {
        $failed = $this->order(null);
        $redemption = $this->createMock(RedemptionService::class);
        $redemption->expects($this->once())->method('giveBack');

        $this->observer($redemption)->execute($this->event(['orders' => [$failed]]));
        $this->observer($redemption)->execute($this->event(['order' => $failed]));
    }

    private function observer(RedemptionService $redemption): ReturnOnFailure
    {
        return new ReturnOnFailure($redemption, $this->createMock(LoggerInterface::class));
    }

    private function event(array $data): Observer
    {
        return new Observer(['event' => new Event($data)]);
    }

    private function order(?int $id): Order
    {
        $data = ['gift_cards_taken' => true, 'base_gift_cards_amount' => 25.0];
        $order = $this->createMock(Order::class);
        $order->method('getId')->willReturn($id);
        $order->method('getData')->willReturnCallback(static function ($key) use (&$data) {
            return $data[$key] ?? null;
        });
        $order->method('setData')->willReturnCallback(static function ($key, $value) use (&$data, $order) {
            $data[$key] = $value;

            return $order;
        });

        return $order;
    }
}
