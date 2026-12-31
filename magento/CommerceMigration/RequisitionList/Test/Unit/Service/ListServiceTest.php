<?php
/**
 * @package CommerceMigration_RequisitionList
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RequisitionList\Test\Unit\Service;

use CommerceMigration\RequisitionList\Exception\ListException;
use CommerceMigration\RequisitionList\Mapper\OptionsMapper;
use CommerceMigration\RequisitionList\Model\Config;
use CommerceMigration\RequisitionList\Model\ResourceModel\Lists;
use CommerceMigration\RequisitionList\Service\ListService;
use CommerceMigration\RequisitionList\Validator\ListValidator;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;

class ListServiceTest extends TestCase
{
    public function testNoMoreListsThanTheStoreAllows(): void
    {
        $lists = $this->createMock(Lists::class);
        $lists->method('ofCustomer')->willReturn([['entity_id' => 1], ['entity_id' => 2]]);
        $lists->expects($this->never())->method('insert');

        $this->expectException(ListException::class);
        $this->service($lists, 2)->save(5, 0, 'Third', '');
    }

    public function testZeroMeansNoLimit(): void
    {
        $lists = $this->createMock(Lists::class);
        $lists->method('ofCustomer')->willReturn([['entity_id' => 1], ['entity_id' => 2]]);
        $lists->method('insert')->willReturn(3);

        $this->assertSame(3, $this->service($lists, 0)->save(5, 0, 'Third', ''));
    }

    private function service(Lists $lists, int $maximum): ListService
    {
        $config = $this->createMock(Config::class);
        $config->method('maximumLists')->willReturn($maximum);

        return new ListService(
            $lists,
            new ListValidator(),
            $this->createMock(OptionsMapper::class),
            $this->createMock(StoreManagerInterface::class),
            $config
        );
    }
}
