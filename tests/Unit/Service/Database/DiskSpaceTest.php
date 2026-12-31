<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Database;

use CommerceMigration\ResourceModel\Convert\ConvertDatabase;
use CommerceMigration\Service\Database\DiskSpace;
use PHPUnit\Framework\TestCase;

/**
 * Three times the database must be free where MySQL writes.
 */
class DiskSpaceTest extends TestCase
{
    public function testTooLittleSpaceStops(): void
    {
        self::assertStringContainsString('Too little disk space', $this->problem(2.9e9));
        self::assertSame('', $this->problem(3e9));
    }

    public function testAnUnseenFolderDoesNotStop(): void
    {
        self::assertSame('', $this->problem(null));
    }

    private function problem(?float $free): string
    {
        $database = $this->createStub(ConvertDatabase::class);
        $database->method('value')->willReturnCallback(
            fn (string $sql): string => str_contains($sql, 'datadir') ? '/data' : '1000000000'
        );
        $space = new class ($free) extends DiskSpace {
            private ?float $free;

            public function __construct(?float $free)
            {
                $this->free = $free;
            }

            protected function freeBytes(string $folder): ?float
            {
                return $this->free;
            }
        };

        return $space->problem($database);
    }
}
