<?php
/**
 * @package CommerceMigration_RequisitionList
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RequisitionList\Test\Unit\Validator;

use CommerceMigration\RequisitionList\Exception\ListException;
use CommerceMigration\RequisitionList\Validator\ListValidator;
use PHPUnit\Framework\TestCase;

/**
 * What a list may hold.
 */
class ListValidatorTest extends TestCase
{
    public function testRefusesAnEmptyName(): void
    {
        $this->expectException(ListException::class);
        (new ListValidator())->validate('', '');
    }

    public function testRefusesANameLongerThanTheColumn(): void
    {
        $this->expectException(ListException::class);
        (new ListValidator())->validate(str_repeat('a', 41), '');
    }

    public function testRefusesAQuantityOfZero(): void
    {
        $this->expectException(ListException::class);
        (new ListValidator())->validateQty(0.0);
    }
}
