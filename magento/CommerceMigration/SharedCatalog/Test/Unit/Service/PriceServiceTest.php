<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Test\Unit\Service;

use CommerceMigration\SharedCatalog\Exception\CatalogException;
use CommerceMigration\SharedCatalog\Service\CatalogFinder;
use CommerceMigration\SharedCatalog\Service\CustomerGroupService;
use CommerceMigration\SharedCatalog\Service\PriceService;
use Magento\Catalog\Api\Data\TierPriceInterface;
use Magento\Catalog\Api\Data\TierPriceInterfaceFactory;
use Magento\Catalog\Api\TierPriceStorageInterface;
use PHPUnit\Framework\TestCase;

class PriceServiceTest extends TestCase
{
    public function testADiscountIsSavedForTheGroupAndTheGuests(): void
    {
        $price = $this->createMock(TierPriceInterface::class);
        $price->expects($this->exactly(2))->method('setPriceType')->with(TierPriceInterface::PRICE_TYPE_DISCOUNT);
        $price->expects($this->exactly(2))->method('setQuantity')->with(5.0);
        $storage = $this->createMock(TierPriceStorageInterface::class);
        $storage->expects($this->once())->method('update')->willReturn([]);

        $this->assertSame(1, $this->service($storage, $price)->import(1, "SKU-1,10%,5\n"));
    }

    public function testRefusesALineWithoutAPrice(): void
    {
        $storage = $this->createMock(TierPriceStorageInterface::class);
        $storage->expects($this->never())->method('update');

        $this->expectException(CatalogException::class);
        $this->service($storage, $this->createStub(TierPriceInterface::class))->import(1, 'SKU-1');
    }

    private function service(TierPriceStorageInterface $storage, TierPriceInterface $price): PriceService
    {
        $finder = $this->createStub(CatalogFinder::class);
        $finder->method('get')->willReturn(['customer_group_id' => 4]);
        $finder->method('groups')->willReturn([4, 0]);
        $groups = $this->createStub(CustomerGroupService::class);
        $groups->method('code')->willReturn('Wholesale');
        $factory = $this->createStub(TierPriceInterfaceFactory::class);
        $factory->method('create')->willReturn($price);

        return new PriceService($finder, $groups, $storage, $factory);
    }
}
