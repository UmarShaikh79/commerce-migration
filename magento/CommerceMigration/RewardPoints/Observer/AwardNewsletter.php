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
use Magento\Newsletter\Model\ResourceModel\Subscriber\CollectionFactory;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Points for a first newsletter subscription.
 */
class AwardNewsletter implements ObserverInterface
{
    /** @var Config */
    private Config $config;

    /** @var AwardService */
    private AwardService $awards;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /** @var CollectionFactory */
    private CollectionFactory $subscribers;

    /**
     * Constructor.
     *
     * @param Config $config
     * @param AwardService $awards
     * @param StoreManagerInterface $storeManager
     * @param CollectionFactory $subscribers
     */
    public function __construct(
        Config $config,
        AwardService $awards,
        StoreManagerInterface $storeManager,
        CollectionFactory $subscribers
    ) {
        $this->config = $config;
        $this->awards = $awards;
        $this->storeManager = $storeManager;
        $this->subscribers = $subscribers;
    }

    /**
     * @inheritdoc
     */
    public function execute(Observer $observer)
    {
        $subscriber = $observer->getEvent()->getData('subscriber');
        $customerId = (int) $subscriber->getCustomerId();
        if (!$subscriber->isObjectNew()) {
            return;
        }

        if ($customerId === 0) {
            return;
        }

        // Unconfirmed counts too.
        $status = (int) $subscriber->getData('subscriber_status');
        if (!in_array($status, [1, 4], true)) {
            return;
        }

        $others = $this->subscribers->create()
            ->addFieldToFilter('customer_id', $customerId)
            ->addFieldToFilter('subscriber_id', ['neq' => $subscriber->getId()]);
        if ($others->getSize() > 0) {
            return;
        }

        $websiteId = (int) $this->storeManager->getStore($subscriber->getStoreId())->getWebsiteId();
        $change = new Change(
            $this->config->number('points/newsletter', $websiteId),
            PointsService::NEWSLETTER,
            '',
            (int) $subscriber->getId(),
            0.0,
            '',
            ['email' => $subscriber->getSubscriberEmail()]
        );
        $this->awards->award($customerId, $websiteId, $change);
    }
}
