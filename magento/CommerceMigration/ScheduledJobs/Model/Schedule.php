<?php
/**
 * @package CommerceMigration_ScheduledJobs
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ScheduledJobs\Model;

/**
 * Whether a job is due.
 */
class Schedule
{
    public const DAILY = 'D';
    public const WEEKLY = 'W';
    public const MONTHLY = 'M';

    private const DAYS = [self::DAILY => 1, self::WEEKLY => 7, self::MONTHLY => 28];

    /**
     * Tells whether it is due.
     *
     * @param array<string,mixed> $job
     * @param int $now
     * @return bool
     */
    public function isDue(array $job, int $now): bool
    {
        $days = self::DAYS[(string) $job['freq']] ?? 0;
        if (!$days) {
            return false;
        }

        if (!(int) $job['status']) {
            return false;
        }

        $time = str_replace(',', ':', (string) $job['start_time']);
        $today = strtotime(gmdate('Y-m-d', $now) . ' ' . $time . ' UTC');
        if ($today === false) {
            return false;
        }

        if ($now < $today) {
            return false;
        }

        $last = $job['last_run_date'] ? (int) strtotime($job['last_run_date'] . ' UTC') : 0;

        return $last < $today - ($days - 1) * 86400;
    }
}
