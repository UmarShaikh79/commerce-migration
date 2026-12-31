<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Observer;

use CommerceMigration\RewardPoints\Model\Config;
use CommerceMigration\RewardPoints\Model\ResourceModel\Points;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * A new number of days moves the dynamic expiry dates.
 */
class UpdateDynamicExpiry implements ObserverInterface
{
    /** @var Config */
    private Config $config;

    /** @var Points */
    private Points $resource;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /**
     * Constructor.
     *
     * @param Config $config
     * @param Points $resource
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(Config $config, Points $resource, StoreManagerInterface $storeManager)
    {
        $this->config = $config;
        $this->resource = $resource;
        $this->storeManager = $storeManager;
    }

    /**
     * @inheritdoc
     */
    public function execute(Observer $observer)
    {
        foreach ($this->storeManager->getWebsites() as $website) {
            $websiteId = (int) $website->getId();
            $days = $this->config->number('general/expiration_days', $websiteId);
            $this->resource->writeDynamicExpiry($websiteId, $days);
        }
    }
}
