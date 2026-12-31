<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Upgrade;

use CommerceMigration\Service\Upgrade\DryRunReader;
use PHPUnit\Framework\TestCase;

/**
 * Anything that would throw data away is reported; key changes are not.
 */
final class DryRunReaderTest extends TestCase
{
    public function testDroppedTablesAndColumnsAreFound(): void
    {
        $log = "ALTER TABLE `a` DROP FOREIGN KEY `K`, DROP INDEX `I`\n\n"
            . "ALTER TABLE `b` DROP COLUMN `x`, DROP COLUMN `y`\n\n"
            . "DROP TABLE `c`\n";

        self::assertSame(['column b.x', 'column b.y', 'table c'], (new DryRunReader())->execute($log));
    }
}
