<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Copy;

use CommerceMigration\Service\Copy\DumpFilter;
use PHPUnit\Framework\TestCase;

/**
 * A copy may change definers and accepted keys, and nothing else.
 */
final class DumpFilterTest extends TestCase
{
    public function testOnlyTheAcceptedKeyOfThatTableIsRelaxed(): void
    {
        $filter = new DumpFilter();
        $accepted = ['a.U'];
        $key = "  UNIQUE KEY `U` (`x`),\n";

        $filter->filter("CREATE TABLE `b` (\n", $accepted);
        self::assertSame($key, $filter->filter($key, $accepted));
        $filter->filter("CREATE TABLE `a` (\n", $accepted);
        self::assertSame("  KEY `U` (`x`),\n", $filter->filter($key, $accepted));
    }

    public function testDefinersGoAndDataStays(): void
    {
        $filter = new DumpFilter();
        $data = "INSERT INTO `a` VALUES ('DEFINER=`u`@`h`');\n";

        self::assertSame($data, $filter->filter($data, []));
        self::assertStringNotContainsString('DEFINER', $filter->filter("/*!50003 CREATE*/ /*!50017 DEFINER=`u`@`h`*/ /*!50003 TRIGGER t */\n", []));
    }
}
