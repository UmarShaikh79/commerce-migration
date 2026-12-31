<?php
/**
 * @package CommerceMigration_ScheduledJobs
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ScheduledJobs\Cron;

use CommerceMigration\ScheduledJobs\Service\JobService;

/**
 * Looks for due jobs.
 */
class Run
{
    /** @var \CommerceMigration\ScheduledJobs\Service\JobService */
    private JobService $jobs;

    /**
     * Constructor.
     *
     * @param JobService $jobs
     */
    public function __construct(
        JobService $jobs
    ) {
        $this->jobs = $jobs;
    }

    /**
     * Run the job.
     *
     * @return void
     */
    public function execute(): void
    {
        $this->jobs->runDue();
    }
}
