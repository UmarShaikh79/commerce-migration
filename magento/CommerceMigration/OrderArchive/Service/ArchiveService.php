<?php
/**
 * @package CommerceMigration_OrderArchive
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\OrderArchive\Service;

use CommerceMigration\OrderArchive\Model\ResourceModel\Archive;
use Magento\Framework\App\Config\ScopeConfigInterface;

/**
 * Archives old finished orders, using the settings Commerce uses.
 */
class ArchiveService
{
    /** @var \CommerceMigration\OrderArchive\Model\ResourceModel\Archive */
    private Archive $archive;

    /** @var \Magento\Framework\App\Config\ScopeConfigInterface */
    private ScopeConfigInterface $config;

    /**
     * Constructor.
     *
     * @param Archive $archive
     * @param ScopeConfigInterface $config
     */
    public function __construct(
        Archive $archive,
        ScopeConfigInterface $config
    ) {
        $this->archive = $archive;
        $this->config = $config;
    }

    private const PREFIX = 'sales/magento_salesarchive/';
    private const BATCH = 1000;

    /**
     * Run the archive service.
     *
     * @return int How many orders were archived.
     */
    public function run(): int
    {
        if (!$this->config->isSetFlag(self::PREFIX . 'active')) {
            return 0;
        }

        $statuses = $this->statuses();
        if ($statuses === []) {
            return 0;
        }

        $days = (int) $this->config->getValue(self::PREFIX . 'age');
        $ids = $this->archive->candidates($statuses, gmdate('Y-m-d H:i:s', time() - $days * 86400), self::BATCH);
        $this->archive->archive($ids);

        return count($ids);
    }

    /**
     * Archives the orders picked in the admin, whatever their age.
     *
     * @param int[] $orderIds
     * @return int Orders archived.
     */
    public function archiveChosen(array $orderIds): int
    {
        $statuses = $this->statuses();
        if ($orderIds === [] || $statuses === []) {
            return 0;
        }

        $ids = $this->archive->eligible($orderIds, $statuses);
        $this->archive->archive($ids);

        return count($ids);
    }

    /**
     * Restore the archive service.
     *
     * @param int $orderId
     * @return bool Whether it was in the archive.
     */
    public function restore(int $orderId): bool
    {
        if (!$this->archive->isArchived($orderId)) {
            return false;
        }

        $this->archive->restore([$orderId]);

        return true;
    }

    private function statuses(): array
    {
        return array_filter(explode(',', (string) $this->config->getValue(self::PREFIX . 'order_statuses')));
    }
}
