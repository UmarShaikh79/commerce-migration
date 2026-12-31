<?php
/**
 * @package CommerceMigration_ScheduledJobs
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ScheduledJobs\Test\Unit\Model;

use CommerceMigration\ScheduledJobs\Model\Schedule;
use PHPUnit\Framework\TestCase;

/**
 * When a job is due.
 */
class ScheduleTest extends TestCase
{
    /**
     * @return void
     */
    public function testRunsOncePerPeriodAfterItsTime(): void
    {
        $schedule = new Schedule();
        $job = ['freq' => 'D', 'status' => 1, 'start_time' => '02:00:00', 'last_run_date' => null];

        $this->assertFalse($schedule->isDue($job, strtotime('2027-01-05 01:00 UTC')));
        $this->assertTrue($schedule->isDue($job, strtotime('2027-01-05 03:00 UTC')));

        $job['last_run_date'] = '2027-01-05 02:05:00';
        $this->assertFalse($schedule->isDue($job, strtotime('2027-01-05 23:00 UTC')));
        $this->assertTrue($schedule->isDue($job, strtotime('2027-01-06 02:00 UTC')));

        $job['freq'] = 'W';
        $this->assertFalse($schedule->isDue($job, strtotime('2027-01-11 02:00 UTC')));
        $this->assertTrue($schedule->isDue($job, strtotime('2027-01-12 02:00 UTC')));
    }
}
