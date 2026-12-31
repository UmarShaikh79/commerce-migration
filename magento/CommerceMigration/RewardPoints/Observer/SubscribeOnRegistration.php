<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Observer;

use CommerceMigration\RewardPoints\Model\Config;
use CommerceMigration\RewardPoints\Service\SubscriptionService;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * A new customer gets the points emails, when the store says so.
 */
class SubscribeOnRegistration implements ObserverInterface
{
    /** @var \CommerceMigration\RewardPoints\Model\Config */
    private Config $config;

    /** @var \CommerceMigration\RewardPoints\Service\SubscriptionService */
    private SubscriptionService $subscriptions;

    /**
     * Constructor.
     *
     * @param Config $config
     * @param SubscriptionService $subscriptions
     */
    public function __construct(Config $config, SubscriptionService $subscriptions)
    {
        $this->config = $config;
        $this->subscriptions = $subscriptions;
    }

    /**
     * @inheritdoc
     */
    public function execute(Observer $observer)
    {
        if ($this->config->number('notification/subscribe_by_default') !== 1) {
            return;
        }

        $this->subscriptions->save((int) $observer->getEvent()->getCustomer()->getId(), true, true);
    }
}
