<?php
/**
 * @package CommerceMigration_CustomerAttributes
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */
declare(strict_types=1);

namespace CommerceMigration\CustomerAttributes\Test\Unit\Service;

use CommerceMigration\CustomerAttributes\Service\AddressValues;
use CommerceMigration\CustomerAttributes\Service\AttributeCodes;
use PHPUnit\Framework\TestCase;

class AddressValuesTest extends TestCase
{
    public function testWhatAFormSendsBecomesOneString(): void
    {
        $values = new AddressValues($this->createMock(AttributeCodes::class));

        self::assertSame('4,7', $values->flatten(['4', '7']));
        self::assertSame('/a/b.pdf', $values->flatten([['file' => '/a/b.pdf', 'name' => 'b.pdf']]));
        self::assertSame('/a/b.pdf', $values->flatten(['file' => '/a/b.pdf']));
        self::assertSame('text', $values->flatten('text'));
    }
}
