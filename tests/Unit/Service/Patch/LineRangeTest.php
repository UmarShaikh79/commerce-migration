<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Patch;

use CommerceMigration\Data\Finding;
use CommerceMigration\Exception\PatchException;
use CommerceMigration\Service\Patch\LineRange;
use PHPUnit\Framework\TestCase;

class LineRangeTest extends TestCase
{
    public function testReplacesOnlyTheRange(): void
    {
        $lineRange = new LineRange();
        $result = $lineRange->replace("a\nb\nc\nd\n", $this->finding(2, 3), "x\n");

        $this->assertSame("a\nx\nd\n", $result);
    }

    public function testEmptyReplacementRemovesTheRange(): void
    {
        $lineRange = new LineRange();

        $this->assertSame("a\nc", $lineRange->replace("a\nb\nc", $this->finding(2, 2), ''));
    }

    public function testRejectsRangeOutsideTheFile(): void
    {
        $lineRange = new LineRange();
        $this->expectException(PatchException::class);

        $lineRange->read("a\nb", $this->finding(2, 9));
    }

    private function finding(int $start, int $end): Finding
    {
        $finding = new Finding();
        $finding->setStartLine($start);
        $finding->setEndLine($end);

        return $finding;
    }
}
