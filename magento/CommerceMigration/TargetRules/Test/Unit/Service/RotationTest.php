<?php
/**
 * @package CommerceMigration_TargetRules
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\TargetRules\Test\Unit\Service;

use CommerceMigration\TargetRules\Model\Config;
use CommerceMigration\TargetRules\Service\Rotation;
use PHPUnit\Framework\TestCase;

/**
 * How rule products are ordered and cut.
 */
class RotationTest extends TestCase
{
    private const PRIORITIES = [9 => 2, 4 => 1, 7 => 2, 2 => 3, 5 => 1];

    /**
     * @return void
     */
    public function testByPriorityThenId(): void
    {
        $rotation = new Rotation();

        self::assertSame([4, 5, 7, 9, 2], array_keys($rotation->reorder(self::PRIORITIES, Config::BY_PRIORITY, 20)));
        self::assertSame([4, 5, 7], array_keys($rotation->reorder(self::PRIORITIES, Config::BY_PRIORITY, 3)));
    }

    /**
     * @return void
     */
    public function testShuffleKeepsPriorities(): void
    {
        $result = (new Rotation())->reorder(self::PRIORITIES, Config::SHUFFLE, 20);

        self::assertSame([1, 1, 2, 2, 3], array_values($result));
        self::assertEqualsCanonicalizing([9, 4, 7, 2, 5], array_keys($result));
    }

    /**
     * @return void
     */
    public function testWeightedRandomCutsAndKeepsPriorities(): void
    {
        $result = (new Rotation())->reorder(self::PRIORITIES, Config::WEIGHTED_RANDOM, 3);

        self::assertCount(3, $result);
        $sorted = array_values($result);
        sort($sorted);
        self::assertSame($sorted, array_values($result));
        foreach ($result as $id => $priority) {
            self::assertSame(self::PRIORITIES[$id], $priority);
        }
    }

    /**
     * @return void
     */
    public function testNoRoomGivesNothing(): void
    {
        self::assertSame([], (new Rotation())->reorder(self::PRIORITIES, Config::BY_PRIORITY, 0));
    }
}
