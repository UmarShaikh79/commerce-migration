<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Stage;

use CommerceMigration\Data\Verify\TableHash;
use CommerceMigration\Exception\VerifyException;
use CommerceMigration\ResourceModel\Verify\VerifyReaderInterface;
use CommerceMigration\Service\Stage\BaselineRecheck;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A stage may not start from data that changed after it was verified.
 */
class BaselineRecheckTest extends TestCase
{
    private string $folder;

    protected function setUp(): void
    {
        $this->folder = sys_get_temp_dir() . '/baseline-' . bin2hex(random_bytes(4));
        mkdir($this->folder, 0700, true);
        file_put_contents($this->folder . '/baseline.json', json_encode(['a' => ['digest' => 'one']]));
    }

    protected function tearDown(): void
    {
        unlink($this->folder . '/baseline.json');
        rmdir($this->folder);
    }

    public static function changes(): array
    {
        return ['a row changed' => [['a'], 'two'], 'a table gone' => [[], 'one'], 'a new table' => [['a', 'b'], 'one']];
    }

    public function testTheSameDataPasses(): void
    {
        $this->expectNotToPerformAssertions();
        $this->recheck(['a'], 'one');
    }

    #[DataProvider('changes')]
    public function testAChangeStops(array $tables, string $digest): void
    {
        $this->expectException(VerifyException::class);
        $this->recheck($tables, $digest);
    }

    private function recheck(array $tables, string $digest): void
    {
        $hash = (new TableHash())->setDigest($digest);
        $reader = $this->createStub(VerifyReaderInterface::class);
        $reader->method('fullTables')->willReturn($tables);
        $reader->method('columns')->willReturn([]);
        $reader->method('tableHash')->willReturn($hash);
        (new BaselineRecheck())->execute($reader, $this->folder . '/report.md');
    }
}
