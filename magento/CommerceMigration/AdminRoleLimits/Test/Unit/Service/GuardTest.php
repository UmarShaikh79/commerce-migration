<?php
/**
 * @package CommerceMigration_AdminRoleLimits
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\AdminRoleLimits\Test\Unit\Service;

use CommerceMigration\AdminRoleLimits\Data\Scope;
use CommerceMigration\AdminRoleLimits\Model\ResourceModel\Record;
use CommerceMigration\AdminRoleLimits\Service\AccessRule;
use CommerceMigration\AdminRoleLimits\Service\CatalogScope;
use CommerceMigration\AdminRoleLimits\Service\Guard;
use PHPUnit\Framework\TestCase;

/**
 * What a limited admin may open.
 */
class GuardTest extends TestCase
{
    public function testAnUnlimitedAdminOpensAnything(): void
    {
        self::assertTrue($this->guard(9)->allows(new Scope(), 'adminhtml_system_config_edit'));
    }

    public function testRefusesAPageThatIsNotListed(): void
    {
        self::assertFalse($this->guard(1)->allows(new Scope(true, [1], [1]), 'system_store_index'));
    }

    public function testOpensAnOrderOfItsStoreOnly(): void
    {
        $scope = new Scope(true, [1], [1]);

        self::assertTrue($this->guard(1)->allows($scope, 'sales_order_view', ['order_id' => 5]));
        self::assertFalse($this->guard(2)->allows($scope, 'sales_order_view', ['order_id' => 5]));
        self::assertFalse($this->guard(null)->allows($scope, 'sales_order_view', ['order_id' => 5]));
        self::assertFalse($this->guard(1)->allows($scope, 'sales_order_view'));
    }

    public function testOpensOnlyFilteredListings(): void
    {
        $scope = new Scope(true, [1], [1]);

        self::assertTrue($this->guard(1)->allows($scope, 'mui_index_render', ['namespace' => 'sales_order_grid']));
        $listing = ['namespace' => 'design_config_listing'];
        self::assertFalse($this->guard(1)->allows($scope, 'mui_index_render', $listing));
    }

    /**
     * A guard over records that all belong to one place.
     *
     * @param int|null $place
     * @return Guard
     */
    public function testAReportIsForOneWebsiteOfTheRole(): void
    {
        $scope = new Scope(true, [1], [1]);
        $action = 'reports_report_sales_sales';

        self::assertTrue($this->guard(1)->allows($scope, $action, ['website' => 1]));
        self::assertFalse($this->guard(1)->allows($scope, $action, ['website' => 2]));
        self::assertFalse($this->guard(1)->allows($scope, $action, ['website' => 1, 'store_ids' => '2']));
        self::assertFalse($this->guard(1)->allows($scope, $action));
    }

    private function guard(?int $place): Guard
    {
        $records = $this->createStub(Record::class);
        $records->method('place')->willReturn($place);

        return new Guard(new AccessRule(), $records, $this->createStub(CatalogScope::class));
    }
}
