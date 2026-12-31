<?php
/**
 * @package CommerceMigration_StoreCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\StoreCredit\Observer;

use CommerceMigration\StoreCredit\Model\Config;
use CommerceMigration\StoreCredit\Service\BalanceService;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Takes money that leaves a gift card: a refund, a canceled order or a redeemed card.
 */
class ReceiveGiftCardValue implements ObserverInterface
{
    private const ACTIONS = [
        'refunded' => BalanceService::REFUNDED,
        'reverted' => BalanceService::REVERTED,
        'redeemed' => BalanceService::UPDATED,
    ];

    /** @var BalanceService */
    private BalanceService $balanceService;

    /** @var Config */
    private Config $config;

    /**
     * Constructor.
     *
     * @param BalanceService $balanceService
     * @param Config $config
     */
    public function __construct(BalanceService $balanceService, Config $config)
    {
        $this->balanceService = $balanceService;
        $this->config = $config;
    }

    /**
     * @inheritdoc
     */
    public function execute(Observer $observer)
    {
        $transfer = $observer->getEvent()->getData('transfer');
        $reason = (string) $transfer->getData('reason');
        $websiteId = (int) $transfer->getData('website_id');
        // A canceled order returns its money even while store credit is switched off.
        if ($reason !== 'reverted') {
            if (!$this->config->isEnabled($websiteId)) {
                return;
            }
        }

        $this->balanceService->change(
            (int) $transfer->getData('customer_id'),
            $websiteId,
            (float) $transfer->getData('amount'),
            self::ACTIONS[$reason],
            (string) $transfer->getData('info')
        );
        $transfer->setData('taken', true);
    }
}
