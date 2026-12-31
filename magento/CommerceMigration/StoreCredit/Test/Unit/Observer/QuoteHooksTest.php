<?php
/**
 * @package CommerceMigration_StoreCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\StoreCredit\Test\Unit\Observer;

use CommerceMigration\StoreCredit\Observer\ReturnOnRestoredCart;
use CommerceMigration\StoreCredit\Plugin\QuoteUsage;
use CommerceMigration\StoreCredit\Service\RedemptionService;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Quote\Model\Quote;
use Magento\Sales\Model\Order;
use PHPUnit\Framework\TestCase;

class QuoteHooksTest extends TestCase
{
    public function testAnEmptiedCartStopsUsingStoreCredit(): void
    {
        $quote = $this->createMock(Quote::class);
        $quote->method('getAllVisibleItems')->willReturn([]);
        $quote->expects(self::once())->method('setData')->with('use_customer_balance', 0);

        (new QuoteUsage())->afterRemoveItem($quote, $quote);
    }

    public function testACanceledOrderGivesNothingBackTwice(): void
    {
        $order = $this->createStub(Order::class);
        $order->method('isCanceled')->willReturn(true);
        $redemption = $this->createMock(RedemptionService::class);
        $redemption->expects(self::never())->method('giveBack');

        (new ReturnOnRestoredCart($redemption))->execute(new Observer(['event' => new Event(['order' => $order])]));
    }
}
