<?php
/**
 * @package CommerceMigration_AdminLog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\AdminLog\Cron;

use CommerceMigration\AdminLog\Service\Recorder;

/**
 * Removes old log entries.
 */
class Clean
{
    /** @var \CommerceMigration\AdminLog\Service\Recorder */
    private Recorder $recorder;

    /**
     * Constructor.
     *
     * @param Recorder $recorder
     */
    public function __construct(
        Recorder $recorder
    ) {
        $this->recorder = $recorder;
    }

    /**
     * Run the job.
     *
     * @return void
     */
    public function execute(): void
    {
        $this->recorder->clean();
    }
}
