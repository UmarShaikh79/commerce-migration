<?php
/**
 * @package CommerceMigration_CustomerSegments
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerSegments\Test\Unit\Model;

use CommerceMigration\CustomerSegments\Data\Subject;
use CommerceMigration\CustomerSegments\Model\Condition\Combine;
use CommerceMigration\CustomerSegments\Model\Condition\SegmentConditionInterface;
use PHPUnit\Framework\TestCase;

/**
 * "All or any of these are true or false".
 */
class CombineTest extends TestCase
{
    /**
     * @return void
     */
    public function testAllAnyTrueAndFalse(): void
    {
        self::assertFalse($this->met('all', '1', [true, false]));
        self::assertTrue($this->met('any', '1', [true, false]));
        self::assertTrue($this->met('any', '0', [true, false]));
        self::assertTrue($this->met('all', '0', [false, false]));
    }

    /**
     * @return void
     */
    public function testEmptyGroups(): void
    {
        self::assertTrue($this->met('all', '1', []));
        self::assertFalse($this->met('any', '1', []));
    }

    /**
     * @return void
     */
    public function testAConditionThatCannotBeReadIsNotMet(): void
    {
        $group = $this->group('all', '0');
        $group->setData('conditions', [new \stdClass()]);

        self::assertFalse($group->isMet(new Subject(1, 1, [1])));
    }

    /**
     * Is a group of fixed answers met.
     *
     * @param string $aggregator
     * @param string $value
     * @param bool[] $answers
     * @return bool
     */
    private function met(string $aggregator, string $value, array $answers): bool
    {
        $conditions = [];
        foreach ($answers as $answer) {
            $condition = $this->createMock(SegmentConditionInterface::class);
            $condition->method('isMet')->willReturn($answer);
            $conditions[] = $condition;
        }

        $group = $this->group($aggregator, $value);
        $group->setData('conditions', $conditions);

        return $group->isMet(new Subject(1, 1, [1]));
    }

    /**
     * A group without its services.
     *
     * @param string $aggregator
     * @param string $value
     * @return Combine
     */
    private function group(string $aggregator, string $value): Combine
    {
        $group = $this->getMockBuilder(Combine::class)->disableOriginalConstructor()->onlyMethods([])->getMock();
        $group->setData('aggregator', $aggregator);
        $group->setData('value', $value);

        return $group;
    }
}
