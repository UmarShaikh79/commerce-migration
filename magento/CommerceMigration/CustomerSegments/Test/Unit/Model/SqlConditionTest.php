<?php
/**
 * @package CommerceMigration_CustomerSegments
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerSegments\Test\Unit\Model;

use CommerceMigration\CustomerSegments\Model\ResourceModel\SqlCondition;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use PHPUnit\Framework\TestCase;

/**
 * Operators turned into SQL.
 */
class SqlConditionTest extends TestCase
{
    /**
     * @return void
     */
    public function testComparesOneValueAndSeveral(): void
    {
        self::assertSame("a = '5'", $this->sql()->make('a', '==', '5'));
        self::assertSame("a IN ('5','6')", $this->sql()->make('a', '==', '5, 6'));
        self::assertSame("a NOT IN ('5','6')", $this->sql()->make('a', '!=', ['5', '6']));
        self::assertSame("(a NOT LIKE '%x%')", $this->sql()->make('a', '!{}', 'x'));
    }

    /**
     * @return void
     */
    public function testListColumns(): void
    {
        $any = "(FIND_IN_SET('1', a) > 0 OR FIND_IN_SET('2', a) > 0)";
        self::assertSame($any, $this->sql()->make('a', '[]', ['1', '2']));
        self::assertSame(
            "NOT (FIND_IN_SET('1', a) > 0 AND FIND_IN_SET('2', a) > 0)",
            $this->sql()->make('a', '!finset', ['1', '2'])
        );
    }

    /**
     * @return void
     */
    public function testWhatCannotBeReadMatchesNothing(): void
    {
        self::assertSame('1 = 0', $this->sql()->make('a', '??', '1'));
        self::assertSame('1 = 0', $this->sql()->make('a', '()', ''));
    }

    /**
     * The class with simple quoting.
     *
     * @return SqlCondition
     */
    private function sql(): SqlCondition
    {
        $connection = $this->createMock(AdapterInterface::class);
        $connection->method('quoteInto')->willReturnCallback(
            static fn (string $text, $value) => str_replace('?', "'" . implode("','", (array) $value) . "'", $text)
        );
        $resource = $this->createMock(ResourceConnection::class);
        $resource->method('getConnection')->willReturn($connection);

        return new SqlCondition($resource);
    }
}
