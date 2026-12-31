<?php
/**
 * @package CommerceMigration_OrderArchive
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\OrderArchive\Cron;

use CommerceMigration\OrderArchive\Service\ArchiveService;

/**
 * Archives once a day.
 */
class Run
{
    /** @var \CommerceMigration\OrderArchive\Service\ArchiveService */
    private ArchiveService $archive;

    /**
     * Constructor.
     *
     * @param ArchiveService $archive
     */
    public function __construct(
        ArchiveService $archive
    ) {
        $this->archive = $archive;
    }

    /**
     * Run the job.
     *
     * @return void
     */
    public function execute(): void
    {
        $this->archive->run();
    }
}
