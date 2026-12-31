<?php
/**
 * @package CommerceMigration_CategoryRules
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CategoryRules\Test\Unit\Model;

use CommerceMigration\CategoryRules\Exception\RuleException;
use CommerceMigration\CategoryRules\Model\Conditions;
use PHPUnit\Framework\TestCase;

/**
 * Reading conditions.
 */
class ConditionsTest extends TestCase
{
    /**
     * @return void
     */
    public function testLinesBecomeConditions(): void
    {
        $conditions = new Conditions();
        $read = $conditions->read($conditions->fromText("name like claw hammer AND\nprice lt 20"));

        $this->assertSame('claw hammer', $read[0]['value']);
        $this->assertSame('AND', $read[0]['logic']);
        $this->assertSame('lt', $read[1]['operator']);
    }

    /**
     * @return void
     */
    public function testUnknownOperatorIsRefused(): void
    {
        $this->expectException(RuleException::class);

        (new Conditions())->fromText('name starts x');
    }
}
