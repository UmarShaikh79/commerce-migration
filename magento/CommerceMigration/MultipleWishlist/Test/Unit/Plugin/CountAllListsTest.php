<?php
/**
 * @package CommerceMigration_MultipleWishlist
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\MultipleWishlist\Test\Unit\Plugin;

use CommerceMigration\MultipleWishlist\Model\Config;
use CommerceMigration\MultipleWishlist\Plugin\CountAllLists;
use Magento\Customer\Model\Session;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Wishlist\Helper\Data;
use Magento\Wishlist\Model\ResourceModel\Item\Collection;
use Magento\Wishlist\Model\ResourceModel\Item\CollectionFactory;
use PHPUnit\Framework\TestCase;

/**
 * The header count's collection is left alone unless the feature is on for a signed in customer.
 */
class CountAllListsTest extends TestCase
{
    public function testLeftAloneWhileSwitchedOff(): void
    {
        $result = $this->createStub(Collection::class);

        self::assertSame($result, $this->plugin(false, 7)->afterGetWishlistItemCollection($this->helper(), $result));
    }

    public function testLeftAloneForAGuest(): void
    {
        $result = $this->createStub(Collection::class);

        self::assertSame($result, $this->plugin(true, 0)->afterGetWishlistItemCollection($this->helper(), $result));
    }

    private function helper(): Data
    {
        return $this->createStub(Data::class);
    }

    private function plugin(bool $enabled, int $customerId): CountAllLists
    {
        $config = $this->createStub(Config::class);
        $config->method('isEnabled')->willReturn($enabled);
        $session = $this->getMockBuilder(Session::class)->disableOriginalConstructor()
            ->onlyMethods(['getCustomerId'])->getMock();
        $session->method('getCustomerId')->willReturn($customerId);
        $factory = $this->getMockBuilder(CollectionFactory::class)->disableOriginalConstructor()
            ->onlyMethods(['create'])->getMock();
        $factory->expects($this->never())->method('create');

        return new CountAllLists($config, $session, $this->createStub(StoreManagerInterface::class), $factory);
    }
}
