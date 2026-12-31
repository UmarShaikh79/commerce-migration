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
use CommerceMigration\MultipleWishlist\Service\SearchService;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * What a public search needs before anything is looked up.
 */
class SearchServiceTest extends TestCase
{
    #[DataProvider('refused')]
    public function testShortOrInvalidInputIsRefused(array $params): void
    {
        $lists = $this->createMock(Lists::class);
        $lists->expects($this->never())->method('publicByName');
        $lists->expects($this->never())->method('publicByEmail');

        $this->expectException(WishlistException::class);
        $this->service($lists)->search($params);
    }

    public static function refused(): array
    {
        return [
            'nothing' => [[]],
            'one letter first name' => [['firstname' => 'A', 'lastname' => 'Smith']],
            'one letter last name' => [['firstname' => 'Ann', 'lastname' => 'S']],
            'not an email' => [['email' => 'ann']],
        ];
    }

    public function testAnEmailWinsOverNames(): void
    {
        $lists = $this->createMock(Lists::class);
        $lists->expects($this->once())->method('publicByEmail')->with('ann@example.test', 1)->willReturn([]);
        $lists->expects($this->never())->method('publicByName');

        $this->service($lists)->search(['email' => ' ann@example.test ', 'firstname' => 'Ann']);
    }

    private function service(Lists $lists): SearchService
    {
        $store = $this->createStub(StoreInterface::class);
        $store->method('getWebsiteId')->willReturn(1);
        $stores = $this->createStub(StoreManagerInterface::class);
        $stores->method('getStore')->willReturn($store);

        return new SearchService($lists, $stores);
    }
}
