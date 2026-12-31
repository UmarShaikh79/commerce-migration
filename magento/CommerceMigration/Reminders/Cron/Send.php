<?php
/**
 * @package CommerceMigration_Reminders
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Reminders\Cron;

use CommerceMigration\Reminders\Service\ReminderService;

/**
 * Sends the due reminders once a day.
 */
class Send
{
    /** @var \CommerceMigration\Reminders\Service\ReminderService */
    private ReminderService $reminders;

    /**
     * Constructor.
     *
     * @param ReminderService $reminders
     */
    public function __construct(
        ReminderService $reminders
    ) {
        $this->reminders = $reminders;
    }

    /**
     * Run the job.
     *
     * @return void
     */
    public function execute(): void
    {
        $this->reminders->run();
    }
}
