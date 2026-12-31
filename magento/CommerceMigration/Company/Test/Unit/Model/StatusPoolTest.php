<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Test\Unit\Model;

use CommerceMigration\Company\Model\Config;
use CommerceMigration\Company\Model\StatusPool;
use PHPUnit\Framework\TestCase;

/**
 * Each status says what it allows; an unknown one allows nothing.
 */
class StatusPoolTest extends TestCase
{
    public function testUnknownStatusAllowsNothing(): void
    {
        $standard = [3 => ['label' => 'Blocked', 'can_login' => true, 'can_order' => false]];
        $pool = new StatusPool($this->createMock(Config::class), $standard);

        self::assertTrue($pool->canLogin(3));
        self::assertFalse($pool->canOrder(3));
        self::assertFalse($pool->canLogin(8));
        self::assertFalse($pool->isKnown(8));
    }

    public function testProjectStatusesAreAdded(): void
    {
        $config = $this->createMock(Config::class);
        $config->method('getStatuses')->willReturn([8 => ['label' => 'Own', 'can_login' => true]]);
        $pool = new StatusPool($config, [1 => ['label' => 'Active', 'can_login' => true]]);

        self::assertSame([1 => 'Active', 8 => 'Own'], $pool->getLabels());
        self::assertTrue($pool->canLogin(8));
    }

    public function testAWebsiteMayChangeWhatAStatusAllows(): void
    {
        $config = $this->createMock(Config::class);
        $config->method('getStatuses')->willReturnCallback(
            static fn (?int $websiteId): array => [8 => ['label' => 'Own', 'can_order' => $websiteId === 2]]
        );
        $pool = new StatusPool($config);

        self::assertFalse($pool->canOrder(8));
        self::assertTrue($pool->canOrder(8, 2));
    }
}
