<?php
/**
 * @package CommerceMigration_CustomerSegments
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerSegments\Test\Unit\Model;

use CommerceMigration\CustomerSegments\Model\Condition\ProductHistory;
use CommerceMigration\CustomerSegments\Model\Condition\ProductList;
use CommerceMigration\CustomerSegments\Model\Condition\SalesAmount;
use PHPUnit\Framework\TestCase;

/**
 * What a new group starts with, which the browser sends back if nothing is changed.
 */
class InitialValueTest extends TestCase
{
    /**
     * @return void
     */
    public function testNewGroupsStartWithTheChoiceTheyShow(): void
    {
        self::assertSame('shopping_cart', $this->initialValue(ProductList::class));
        self::assertSame('viewed_history', $this->initialValue(ProductHistory::class));
        self::assertNull($this->initialValue(SalesAmount::class));
    }

    /**
     * The constant of a group.
     *
     * @param string $class
     * @return mixed
     */
    private function initialValue(string $class)
    {
        return (new \ReflectionClassConstant($class, 'INITIAL_VALUE'))->getValue();
    }
}
