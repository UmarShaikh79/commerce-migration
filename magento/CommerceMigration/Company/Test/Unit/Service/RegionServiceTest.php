<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Test\Unit\Service;

use CommerceMigration\Company\Exception\MembershipException;
use CommerceMigration\Company\Service\RegionService;
use Magento\Directory\Helper\Data;
use Magento\Directory\Model\Region;
use Magento\Directory\Model\RegionFactory;
use PHPUnit\Framework\TestCase;

/**
 * A chosen state must belong to the country.
 */
class RegionServiceTest extends TestCase
{
    public function testValuesWithoutACountryStayAsSent(): void
    {
        self::assertSame(['city' => 'Austin'], $this->service(false)->apply(['city' => 'Austin']));
    }

    public function testRequiredStateCannotBeFreeText(): void
    {
        $this->expectException(MembershipException::class);
        $this->service(true)->apply(['country_id' => 'US', 'region' => 'Nowhere']);
    }

    public function testOptionalStateKeepsItsText(): void
    {
        $values = $this->service(false)->apply(['country_id' => 'GB', 'region' => 'Surrey']);

        self::assertSame('0', $values['region_id']);
        self::assertSame('Surrey', $values['region']);
    }

    private function service(bool $required): RegionService
    {
        $region = $this->createMock(Region::class);
        $region->method('load')->willReturnSelf();
        $factory = $this->getMockBuilder(RegionFactory::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['create'])
            ->getMock();
        $factory->method('create')->willReturn($region);
        $directory = $this->createMock(Data::class);
        $directory->method('isRegionRequired')->willReturn($required);

        return new RegionService($directory, $factory);
    }
}
