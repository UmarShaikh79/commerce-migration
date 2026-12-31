<?php
/**
 * Commerce Migration.
 *
 * @package     CommerceMigration
 * @author      Muhammad Umar
 * @license     https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Code;

use CommerceMigration\Exception\PatchException;
use CommerceMigration\Service\Code\SourceEncoding;
use PHPUnit\Framework\TestCase;

final class SourceEncodingTest extends TestCase
{
    public function testAUtf8FileIsUntouched(): void
    {
        $encoding = new SourceEncoding();
        $source = "// caf\u{e9}";

        self::assertSame($source, $encoding->read($source));
        self::assertSame("\u{2013}", $encoding->write("\u{2013}", $source));
    }

    public function testAnotherEncodingKeepsItsBytes(): void
    {
        $encoding = new SourceEncoding();
        $source = "// caf\xE9 \x92";

        self::assertTrue(mb_check_encoding($encoding->read($source), 'UTF-8'));
        self::assertSame($source, $encoding->write($encoding->read($source), $source));
    }

    public function testACharacterTheFileCannotTakeIsRefused(): void
    {
        $this->expectException(PatchException::class);
        (new SourceEncoding())->write("\u{2013}", "// caf\xE9");
    }
}
