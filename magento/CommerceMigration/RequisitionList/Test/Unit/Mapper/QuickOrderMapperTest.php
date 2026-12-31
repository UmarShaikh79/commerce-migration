<?php
/**
 * @package CommerceMigration_RequisitionList
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RequisitionList\Test\Unit\Mapper;

use CommerceMigration\RequisitionList\Mapper\QuickOrderMapper;
use PHPUnit\Framework\TestCase;

/**
 * Reading typed and uploaded lines.
 */
class QuickOrderMapperTest extends TestCase
{
    public function testReadsLinesAndAddsRepeats(): void
    {
        $mapper = new QuickOrderMapper();
        $lines = $mapper->map("sku,qty\r\nA-1,2\n\n\"B 2\";3\nA-1,1\nC-3");

        self::assertSame(['A-1', 'B 2', 'C-3'], array_map(fn ($line) => $line->getSku(), $lines));
        self::assertSame([3.0, 3.0, 1.0], array_map(fn ($line) => $line->getQty(), $lines));
    }

    public function testAQuantityThatIsNotANumberBecomesZero(): void
    {
        $mapper = new QuickOrderMapper();
        $lines = $mapper->map('A-1,many');

        self::assertSame(0.0, $lines[0]->getQty());
    }
}
