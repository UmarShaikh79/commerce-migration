<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Test\Unit\Ui\DataProvider;

use CommerceMigration\Company\Model\ResourceModel\Company\Collection;
use CommerceMigration\Company\Model\ResourceModel\Company\CollectionFactory;
use CommerceMigration\Company\Model\ResourceModel\CustomerAccount;
use CommerceMigration\Company\Service\MethodSettings;
use CommerceMigration\Company\Ui\DataProvider\CompanyFormDataProvider;
use Magento\Customer\Api\Data\GroupInterface;
use Magento\Customer\Api\GroupManagementInterface;
use Magento\Framework\App\Request\DataPersistorInterface;
use Magento\Framework\App\RequestInterface;
use PHPUnit\Framework\TestCase;

/**
 * The new company form must not read the existing companies.
 */
class CompanyFormDataProviderTest extends TestCase
{
    public function testNewFormLoadsNoCompanies(): void
    {
        $collection = $this->createMock(Collection::class);
        $collection->expects(self::never())->method('getItems');
        $factory = $this->getMockBuilder(CollectionFactory::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['create'])
            ->getMock();
        $factory->method('create')->willReturn($collection);
        $group = $this->createMock(GroupInterface::class);
        $group->method('getId')->willReturn(1);
        $groups = $this->createMock(GroupManagementInterface::class);
        $groups->method('getDefaultGroup')->willReturn($group);

        $provider = new CompanyFormDataProvider(
            'form',
            'entity_id',
            'id',
            $factory,
            $this->createMock(DataPersistorInterface::class),
            $this->createMock(CustomerAccount::class),
            $this->createMock(RequestInterface::class),
            $groups,
            $this->createMock(MethodSettings::class)
        );

        self::assertSame(['' => ['customer_group_id' => '1']], $provider->getData());
    }
}
