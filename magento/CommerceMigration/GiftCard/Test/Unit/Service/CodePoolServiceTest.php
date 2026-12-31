<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Test\Unit\Service;

use CommerceMigration\GiftCard\Exception\CodePoolException;
use CommerceMigration\GiftCard\Model\Config;
use CommerceMigration\GiftCard\Model\ResourceModel\CodePool;
use CommerceMigration\GiftCard\Service\CodeGenerator;
use CommerceMigration\GiftCard\Service\CodePoolService;
use PHPUnit\Framework\TestCase;

/**
 * The pool is filled to the asked size and never hands out nothing.
 */
class CodePoolServiceTest extends TestCase
{
    public function testMakesUpForCodesThatAlreadyExisted(): void
    {
        $pool = $this->createMock(CodePool::class);
        $pool->expects(self::exactly(2))->method('add')->willReturnOnConsecutiveCalls(2, 1);

        self::assertSame(3, $this->service($pool)->fill());
    }

    public function testStopsWhenNoNewCodeCanBeMade(): void
    {
        $pool = $this->createMock(CodePool::class);
        $pool->method('add')->willReturn(0);

        $this->expectException(CodePoolException::class);
        $this->service($pool)->fill();
    }

    public function testEmptyPool(): void
    {
        $pool = $this->createMock(CodePool::class);
        $pool->method('take')->willReturn('');

        $this->expectException(CodePoolException::class);
        $this->service($pool)->take();
    }

    private function service(CodePool $pool): CodePoolService
    {
        $config = $this->createMock(Config::class);
        $config->method('getPoolSize')->willReturn(3);

        return new CodePoolService($pool, $this->createMock(CodeGenerator::class), $config);
    }
}
