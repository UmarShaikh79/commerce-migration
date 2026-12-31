<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Test\Unit\Service;

use CommerceMigration\Company\Api\PermissionCheckerInterface;
use CommerceMigration\Company\Model\Config;
use CommerceMigration\Company\Model\ResourceModel\Member;
use CommerceMigration\Company\Service\OrderVisibility;
use CommerceMigration\Company\Service\SubtreeService;
use PHPUnit\Framework\TestCase;

/**
 * Who may see whose order.
 */
class OrderVisibilityTest extends TestCase
{
    public function testSubordinateOrderNeedsTheRight(): void
    {
        self::assertTrue($this->visibility(['Magento_Sales::view_orders_sub'])->canViewOthers(5, 8));
        self::assertFalse($this->visibility([])->canViewOthers(5, 8));
    }

    public function testRightReachesOnlyTheSubtree(): void
    {
        self::assertFalse($this->visibility(['Magento_Sales::view_orders_sub'])->canViewOthers(5, 9));
        self::assertTrue($this->visibility(['Magento_Sales::view_all_orders'])->canViewOthers(5, 9));
    }

    public function testAnotherCompanyIsNeverSeen(): void
    {
        self::assertFalse($this->visibility(['Magento_Sales::view_all_orders'])->canViewOthers(5, 30));
    }

    public function testShopperWithoutCompanyIsNotRestricted(): void
    {
        self::assertTrue($this->visibility([])->canViewOwn(40));
        self::assertFalse($this->visibility([])->canViewOwn(5));
    }

    private function visibility(array $rights): OrderVisibility
    {
        $config = $this->createMock(Config::class);
        $config->method('isActive')->willReturn(true);
        $members = $this->createMock(Member::class);
        $members->method('find')->willReturnCallback(function (int $id) {
            $companies = [5 => 3, 8 => 3, 9 => 3, 30 => 4];

            return isset($companies[$id]) ? ['company_id' => $companies[$id]] : null;
        });
        $permissions = $this->createMock(PermissionCheckerInterface::class);
        $permissions->method('isAllowed')->willReturnCallback(
            fn (int $id, string $right) => in_array($right, $rights, true)
        );
        $subtree = $this->createMock(SubtreeService::class);
        $subtree->method('userIds')->willReturn([5, 8]);

        return new OrderVisibility($config, $members, $permissions, $subtree);
    }
}
