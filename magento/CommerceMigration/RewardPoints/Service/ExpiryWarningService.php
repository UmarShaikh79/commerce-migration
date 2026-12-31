<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Service;

use CommerceMigration\RewardPoints\Model\Config;
use CommerceMigration\RewardPoints\Model\ResourceModel\Points;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Warns customers, once, some days before their points expire.
 */
class ExpiryWarningService
{
    /** @var \CommerceMigration\RewardPoints\Model\ResourceModel\Points */
    private Points $resource;

    /** @var \CommerceMigration\RewardPoints\Service\NotificationService */
    private NotificationService $notifications;

    /** @var \CommerceMigration\RewardPoints\Model\Config */
    private Config $config;

    /** @var \Magento\Store\Model\StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /** @var \Magento\Framework\Stdlib\DateTime\DateTime */
    private DateTime $dateTime;

    /**
     * Constructor.
     *
     * @param Points $resource
     * @param NotificationService $notifications
     * @param Config $config
     * @param StoreManagerInterface $storeManager
     * @param DateTime $dateTime
     */
    public function __construct(
        Points $resource,
        NotificationService $notifications,
        Config $config,
        StoreManagerInterface $storeManager,
        DateTime $dateTime
    ) {
        $this->resource = $resource;
        $this->notifications = $notifications;
        $this->config = $config;
        $this->storeManager = $storeManager;
        $this->dateTime = $dateTime;
    }

    /**
     * Run by cron.
     *
     * @return void
     */
    public function execute(): void
    {
        foreach ($this->storeManager->getWebsites() as $website) {
            $this->warn((int) $website->getId());
        }
    }

    /**
     * The customers of one website.
     *
     * @param int $websiteId
     * @return void
     */
    private function warn(int $websiteId): void
    {
        $days = $this->config->number('notification/expiry_day_before', $websiteId);
        if ($days <= 0) {
            return;
        }

        if (!$this->config->isEnabled($websiteId)) {
            return;
        }

        $now = $this->dateTime->gmtTimestamp();
        $until = $this->dateTime->gmtDate(null, $now + $days * 86400);
        $field = $this->config->expiryField($websiteId);
        $rows = $this->resource->expiring($websiteId, $this->dateTime->gmtDate(), $until, $field);
        foreach ($this->group($rows) as $customer) {
            $sent = $this->notifications->sendExpiryWarning(
                $customer['customer_id'],
                $websiteId,
                $customer['points'],
                $days
            );
            if ($sent) {
                $this->resource->markNotified($customer['entries']);
            }
        }
    }

    /**
     * One row per customer.
     *
     * @param array<int,array<string,mixed>> $rows
     * @return array<int, array{customer_id: int, points: int, entries: int[]}>
     */
    private function group(array $rows): array
    {
        $customers = [];
        foreach ($rows as $row) {
            $id = (int) $row['customer_id'];
            $customers[$id] = $customers[$id] ?? ['customer_id' => $id, 'points' => 0, 'entries' => []];
            $customers[$id]['points'] += (int) $row['points_delta'] - (int) $row['points_used'];
            $customers[$id]['entries'][] = (int) $row['history_id'];
        }

        return $customers;
    }
}
