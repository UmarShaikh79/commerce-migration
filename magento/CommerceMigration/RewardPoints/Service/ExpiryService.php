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
use Psr\Log\LoggerInterface;

/**
 * Takes away points that were not spent before their date.
 */
class ExpiryService
{
    /** @var Points */
    private Points $resource;

    /** @var Config */
    private Config $config;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /** @var DateTime */
    private DateTime $dateTime;

    /** @var LoggerInterface */
    private LoggerInterface $logger;

    /**
     * Constructor.
     *
     * @param Points $resource
     * @param Config $config
     * @param StoreManagerInterface $storeManager
     * @param DateTime $dateTime
     * @param LoggerInterface $logger
     */
    public function __construct(
        Points $resource,
        Config $config,
        StoreManagerInterface $storeManager,
        DateTime $dateTime,
        LoggerInterface $logger
    ) {
        $this->resource = $resource;
        $this->config = $config;
        $this->storeManager = $storeManager;
        $this->dateTime = $dateTime;
        $this->logger = $logger;
    }

    /**
     * Take out the points that ran out, website by website.
     *
     * @return void
     */
    public function execute(): void
    {
        foreach ($this->storeManager->getWebsites() as $website) {
            $websiteId = (int) $website->getId();
            if (!$this->config->isEnabled($websiteId)) {
                continue;
            }

            $now = $this->dateTime->gmtDate();
            foreach ($this->resource->expired($websiteId, $this->config->expiryField($websiteId), $now) as $entry) {
                $this->expire($entry, $now);
            }
        }
    }

    /**
     * Expire the expiry service.
     *
     * @param array<string,mixed> $entry
     * @param string $now
     * @return void
     */
    private function expire(array $entry, string $now): void
    {
        try {
            $this->resource->expire($entry, $now);
        } catch (\Exception $exception) {
            $message = 'Reward points not expired for entry ' . $entry['history_id'];
            $this->logger->error($message . ': ' . $exception->getMessage(), ['exception' => $exception]);
        }
    }
}
