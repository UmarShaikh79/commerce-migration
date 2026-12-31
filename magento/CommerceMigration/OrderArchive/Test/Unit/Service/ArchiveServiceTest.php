<?php
/**
 * @package CommerceMigration_OrderArchive
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\OrderArchive\Test\Unit\Service;

use CommerceMigration\OrderArchive\Model\ResourceModel\Archive;
use CommerceMigration\OrderArchive\Service\ArchiveService;
use Magento\Framework\App\Config\ScopeConfigInterface;
use PHPUnit\Framework\TestCase;

/**
 * Nothing is archived while the setting is off.
 */
class ArchiveServiceTest extends TestCase
{
    /**
     * @return void
     */
    public function testSwitchedOffMovesNothing(): void
    {
        $archive = $this->createMock(Archive::class);
        $archive->expects($this->never())->method('archive');
        $config = $this->createMock(ScopeConfigInterface::class);
        $config->method('isSetFlag')->willReturn(false);

        $this->assertSame(0, (new ArchiveService($archive, $config))->run());
    }

    /**
     * @return void
     */
    public function testOnlyChosenOrdersInAnAllowedStatusAreArchived(): void
    {
        $archive = $this->createMock(Archive::class);
        $archive->expects($this->once())->method('eligible')->with([1, 2], ['complete'])->willReturn([2]);
        $archive->expects($this->once())->method('archive')->with([2]);
        $config = $this->createStub(ScopeConfigInterface::class);
        $config->method('getValue')->willReturn('complete');

        $this->assertSame(1, (new ArchiveService($archive, $config))->archiveChosen([1, 2]));
    }
}
