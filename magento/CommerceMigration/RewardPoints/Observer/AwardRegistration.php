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
use CommerceMigration\RewardPoints\Service\PointsService;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Psr\Log\LoggerInterface;

/**
 * Points for a new account.
 */
class AwardRegistration implements ObserverInterface
{
    /** @var \CommerceMigration\RewardPoints\Service\PointsService */
    private PointsService $points;

    /** @var \CommerceMigration\RewardPoints\Model\Config */
    private Config $config;

    /** @var \Psr\Log\LoggerInterface */
    private LoggerInterface $logger;

    /**
     * Constructor.
     *
     * @param PointsService $points
     * @param Config $config
     * @param LoggerInterface $logger
     */
    public function __construct(PointsService $points, Config $config, LoggerInterface $logger)
    {
        $this->points = $points;
        $this->config = $config;
        $this->logger = $logger;
    }

    /**
     * @inheritdoc
     */
    public function execute(Observer $observer)
    {
        $customer = $observer->getEvent()->getData('customer');
        $websiteId = (int) $customer->getWebsiteId();
        $points = $this->config->number('points/register', $websiteId);
        if (!$this->config->isEnabled($websiteId)) {
            return;
        }

        if ($points === 0) {
            return;
        }

        try {
            $change = new Change($points, PointsService::REGISTER, (string) __('Registration'));
            $this->points->change((int) $customer->getId(), $websiteId, $change);
        } catch (\Exception $exception) {
            $message = 'Reward points not added for a new customer';
            $this->logger->error($message . ': ' . $exception->getMessage(), ['exception' => $exception]);
        }
    }
}
