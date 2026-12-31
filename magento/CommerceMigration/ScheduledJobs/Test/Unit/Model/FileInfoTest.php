<?php
/**
 * @package CommerceMigration_ScheduledJobs
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ScheduledJobs\Test\Unit\Model;

use CommerceMigration\ScheduledJobs\Exception\JobException;
use CommerceMigration\ScheduledJobs\Model\FileInfo;
use PHPUnit\Framework\TestCase;

/**
 * Where a job's file lies.
 */
class FileInfoTest extends TestCase
{
    public function testTheFolderAndNameMakeThePath(): void
    {
        $info = ['file_path' => '/var/import/', 'file_name' => 'a.csv', 'host' => 'ftp.example.com:2121'];

        self::assertSame('var/import/a.csv', (new FileInfo())->path($info));
        self::assertSame('import/a.csv', (new FileInfo())->varPath($info));
        self::assertSame('var/import/b.csv', (new FileInfo())->path($info, 'b.csv'));
        self::assertSame(2121, (new FileInfo())->connection($info)['port']);
    }

    public function testAPathCannotLeaveItsFolder(): void
    {
        $this->expectException(JobException::class);

        (new FileInfo())->path(['file_path' => 'var/../app/etc', 'file_name' => 'env.php']);
    }
}
