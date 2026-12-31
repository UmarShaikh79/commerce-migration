<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Plugin;

use CommerceMigration\RewardPoints\Data\Change;
use CommerceMigration\RewardPoints\Service\NotificationService;
use CommerceMigration\RewardPoints\Service\PointsService;

/**
 * An email after every change of a balance, except expiry, which has its own warning.
 */
class NotifyBalanceChange
{
    /** @var \CommerceMigration\RewardPoints\Service\NotificationService */
    private NotificationService $notifications;

    /**
     * Constructor.
     *
     * @param NotificationService $notifications
     */
    public function __construct(NotificationService $notifications)
    {
        $this->notifications = $notifications;
    }

    /**
     * After points were added or taken.
     *
     * @param PointsService $subject
     * @param int $delta
     * @param int $customerId
     * @param int $websiteId
     * @param Change $change
     * @return int
     */
    public function afterChange(
        PointsService $subject,
        int $delta,
        int $customerId,
        int $websiteId,
        Change $change
    ): int {
        if ($delta !== 0) {
            $this->notifications->sendBalanceUpdate($customerId, $websiteId);
        }

        return $delta;
    }
}
