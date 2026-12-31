<?php
/**
 * @package CommerceMigration_MultipleWishlist
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\MultipleWishlist\Test\Unit\Service;

use CommerceMigration\MultipleWishlist\Exception\WishlistException;
use CommerceMigration\MultipleWishlist\Model\Config;
use CommerceMigration\MultipleWishlist\Model\ResourceModel\Lists;
use CommerceMigration\MultipleWishlist\Service\ListService;
use Magento\Wishlist\Model\WishlistFactory;
use PHPUnit\Framework\TestCase;

class ListServiceTest extends TestCase
{
    public function testTheLimitStopsANewList(): void
    {
        $this->expectException(WishlistException::class);
        $this->service(2)->create(7, 'Third', false);
    }

    public function testANameIsUsedOnce(): void
    {
        $this->expectException(WishlistException::class);
        $this->service(5)->create(7, ' birthday ', false);
    }

    public function testANameIsRequired(): void
    {
        $this->expectException(WishlistException::class);
        $this->service(5)->create(7, '  ', false);
    }

    public function testTheDefaultListStays(): void
    {
        $this->expectExceptionMessage("The default wish list can't be deleted.");
        $this->service(5)->delete(7, 1);
    }

    public function testAnotherCustomersListIsRefused(): void
    {
        $this->expectExceptionMessage('not assigned to your account');
        $this->service(5)->delete(7, 99);
    }

    private function service(int $limit): ListService
    {
        $lists = $this->createMock(Lists::class);
        $lists->method('ofCustomer')->willReturn([1 => ['name' => null], 2 => ['name' => 'Birthday']]);
        $config = $this->createMock(Config::class);
        $config->method('limit')->willReturn($limit);
        $factory = $this->getMockBuilder(WishlistFactory::class)->disableOriginalConstructor()
            ->onlyMethods(['create'])->getMock();
        $factory->expects($this->never())->method('create');

        return new ListService($lists, $factory, $config);
    }
}
