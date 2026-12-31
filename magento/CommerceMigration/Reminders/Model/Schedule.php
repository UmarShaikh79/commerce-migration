<?php
/**
 * @package CommerceMigration_Reminders
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Reminders\Model;

/**
 * A reminder goes once, then again the given days after the first one, as Commerce does.
 */
class Schedule
{
    /**
     * @param string|null $first When the first email went; null when none did.
     * @param string|null $last When the last one went.
     * @param string $schedule Days after the first, such as "3,7".
     * @param int $now
     * @return bool
     */
    public function isDue(?string $first, ?string $last, string $schedule, int $now): bool
    {
        if ($first === null || $last === null) {
            return true;
        }

        $days = array_map('intval', array_filter(explode(',', $schedule), 'strlen'));

        return in_array($this->days($first, $now), $days, true) && $this->days($last, $now) > 0;
    }

    private function days(string $since, int $now): int
    {
        $from = strtotime(substr($since, 0, 10) . ' 00:00:00 UTC');
        $to = strtotime(gmdate('Y-m-d', $now) . ' 00:00:00 UTC');

        return (int) round(($to - $from) / 86400);
    }
}
