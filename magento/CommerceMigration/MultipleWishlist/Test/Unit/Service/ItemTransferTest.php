<?php
/**
 * @package CommerceMigration_MultipleWishlist
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\MultipleWishlist\Test\Unit\Service;

use CommerceMigration\MultipleWishlist\Exception\WishlistException;
use CommerceMigration\MultipleWishlist\Model\ResourceModel\Lists;
use CommerceMigration\MultipleWishlist\Service\ItemTransfer;
use Magento\Wishlist\Model\ItemFactory;
use Magento\Wishlist\Model\WishlistFactory;
use PHPUnit\Framework\TestCase;

/**
 * Whose item may be taken.
 */
class ItemTransferTest extends TestCase
{
    public function testAnItemOfAnotherCustomersPrivateListIsNotCopied(): void
    {
        $this->expectException(WishlistException::class);
        $this->service(['wishlist_id' => 3, 'customer_id' => 8, 'visibility' => 0])->copy(7, 1, 2);
    }

    public function testOnlyAnOwnItemIsMoved(): void
    {
        $this->expectException(WishlistException::class);
        $this->service(['wishlist_id' => 3, 'customer_id' => 8, 'visibility' => 1])->move(7, 1, 2);
    }

    public function testTheTargetIsOneOfTheCustomersLists(): void
    {
        $this->expectExceptionMessage('not assigned to your account');
        $this->service(['wishlist_id' => 3, 'customer_id' => 8, 'visibility' => 1])->copy(7, 1, 99);
    }

    private function service(array $item): ItemTransfer
    {
        $lists = $this->createMock(Lists::class);
        $lists->method('ofItem')->willReturn($item);
        $lists->method('ofCustomer')->willReturn([2 => []]);
        $wishlists = $this->getMockBuilder(WishlistFactory::class)->disableOriginalConstructor()
            ->onlyMethods(['create'])->getMock();
        $items = $this->getMockBuilder(ItemFactory::class)->disableOriginalConstructor()
            ->onlyMethods(['create'])->getMock();
        $items->expects($this->never())->method('create');

        return new ItemTransfer($lists, $wishlists, $items);
    }
}
