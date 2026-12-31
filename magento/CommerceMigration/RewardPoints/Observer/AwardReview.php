<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Observer;

use CommerceMigration\RewardPoints\Data\Change;
use CommerceMigration\RewardPoints\Model\Config;
use CommerceMigration\RewardPoints\Service\AwardService;
use CommerceMigration\RewardPoints\Service\PointsService;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Points for an approved product review.
 */
class AwardReview implements ObserverInterface
{
    /** @var Config */
    private Config $config;

    /** @var AwardService */
    private AwardService $awards;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /**
     * Constructor.
     *
     * @param Config $config
     * @param AwardService $awards
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(Config $config, AwardService $awards, StoreManagerInterface $storeManager)
    {
        $this->config = $config;
        $this->awards = $awards;
        $this->storeManager = $storeManager;
    }

    /**
     * @inheritdoc
     */
    public function execute(Observer $observer)
    {
        $review = $observer->getEvent()->getData('object');
        if (!$review->isApproved()) {
            return;
        }

        if (!$review->getCustomerId()) {
            return;
        }

        $websiteId = (int) $this->storeManager->getStore($review->getStoreId() ?: null)->getWebsiteId();
        $change = new Change(
            $this->config->number('points/review', $websiteId),
            PointsService::REVIEW,
            '',
            (int) $review->getId()
        );
        $limit = $this->config->number('points/review_limit', $websiteId);
        $this->awards->award((int) $review->getCustomerId(), $websiteId, $change, $limit);
    }
}
