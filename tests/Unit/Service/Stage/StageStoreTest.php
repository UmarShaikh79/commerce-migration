<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Stage;

use CommerceMigration\Exception\VerifyException;
use CommerceMigration\Service\Stage\StageStore;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * No stage starts unless the one before it passed.
 */
final class StageStoreTest extends TestCase
{
    private string $file;

    protected function setUp(): void
    {
        $this->file = sys_get_temp_dir() . '/status-' . bin2hex(random_bytes(4)) . '.yaml';
    }

    protected function tearDown(): void
    {
        if (is_file($this->file)) {
            unlink($this->file);
        }
    }

    public function testTheNextStageStartsOnlyAfterAPass(): void
    {
        $store = new StageStore();
        $store->record($this->file, 'copy', StageStore::DONE, 'server/copy');
        $store->assertMayStart($this->file, 'convert', 'server/copy');

        self::assertSame('done', $store->read($this->file)['copy']['state']);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function blocked(): array
    {
        return [
            'still running or crashed' => [StageStore::RUNNING, 'server/copy'],
            'failed' => [StageStore::FAILED, 'server/copy'],
            'passed elsewhere' => [StageStore::DONE, 'server/other'],
        ];
    }

    #[DataProvider('blocked')]
    public function testBlocked(string $state, string $database): void
    {
        $store = new StageStore();
        $store->record($this->file, 'copy', $state, $database);

        $this->expectException(VerifyException::class);
        $store->assertMayStart($this->file, 'convert', 'server/copy');
    }

    public function testRunningAnEarlierStageAgainCancelsLaterOnes(): void
    {
        $store = new StageStore();
        $store->record($this->file, 'copy', StageStore::DONE, 'server/copy');
        $store->record($this->file, 'convert', StageStore::DONE, 'server/copy');
        $store->record($this->file, 'copy', StageStore::FAILED, 'server/copy');

        self::assertArrayNotHasKey('convert', $store->read($this->file));
    }
}
