<?php
/**
 * @package CommerceMigration_ScheduledJobs
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ScheduledJobs\ViewModel;

use CommerceMigration\ScheduledJobs\Model\ResourceModel\Jobs;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * What the screen shows.
 */
class Screen implements ArgumentInterface
{
    /** @var \CommerceMigration\ScheduledJobs\Model\ResourceModel\Jobs */
    private Jobs $jobs;

    /**
     * Constructor.
     *
     * @param Jobs $jobs
     */
    public function __construct(
        Jobs $jobs
    ) {
        $this->jobs = $jobs;
    }

    /**
     * Get jobs.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getJobs(): array
    {
        return $this->jobs->all();
    }
}
