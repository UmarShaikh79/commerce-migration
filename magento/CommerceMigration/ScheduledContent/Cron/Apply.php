<?php
/**
 * @package CommerceMigration_ScheduledContent
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ScheduledContent\Cron;

use CommerceMigration\ScheduledContent\Service\UpdateRunner;

/**
 * Runs the scheduled updates that are due.
 */
class Apply
{
    /** @var UpdateRunner */
    private UpdateRunner $runner;

    /**
     * Constructor.
     *
     * @param UpdateRunner $runner
     */
    public function __construct(UpdateRunner $runner)
    {
        $this->runner = $runner;
    }

    /**
     * Starts and ends what is due.
     *
     * @return void
     */
    public function execute(): void
    {
        $this->runner->run();
    }
}
