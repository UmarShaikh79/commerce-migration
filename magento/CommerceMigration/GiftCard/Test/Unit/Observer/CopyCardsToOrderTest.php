<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Test\Unit\Observer;

use CommerceMigration\GiftCard\Observer\CopyCardsToOrder;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Quote\Model\Quote\Address;
use Magento\Sales\Model\Order;
use PHPUnit\Framework\TestCase;

/**
 * The order gets the cards of the cart.
 */
class CopyCardsToOrderTest extends TestCase
{
    public function testCopiesTheCards(): void
    {
        $address = $this->createMock(Address::class);
        $address->method('getData')->willReturnCallback(static fn (string $key) => $key . ' value');
        $order = $this->getMockBuilder(Order::class)->disableOriginalConstructor()->onlyMethods([])->getMock();
        $event = new Event(['address' => $address, 'order' => $order]);

        (new CopyCardsToOrder())->execute(new Observer(['event' => $event]));

        self::assertSame('gift_cards value', $order->getData('gift_cards'));
        self::assertSame('base_gift_cards_amount value', $order->getData('base_gift_cards_amount'));
    }
}
