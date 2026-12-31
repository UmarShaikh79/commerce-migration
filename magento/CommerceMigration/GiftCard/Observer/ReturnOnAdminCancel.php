<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Observer;

use CommerceMigration\GiftCard\Service\RedemptionService;
use CommerceMigration\GiftCard\Service\StoreCreditGateway;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * An order canceled in the admin gives a registered customer store credit, and a guest the money on the cards.
 */
class ReturnOnAdminCancel implements ObserverInterface
{
    /** @var RedemptionService */
    private RedemptionService $redemption;

    /** @var StoreCreditGateway */
    private StoreCreditGateway $storeCredit;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /**
     * Constructor.
     *
     * @param RedemptionService $redemption
     * @param StoreCreditGateway $storeCredit
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(
        RedemptionService $redemption,
        StoreCreditGateway $storeCredit,
        StoreManagerInterface $storeManager
    ) {
        $this->redemption = $redemption;
        $this->storeCredit = $storeCredit;
        $this->storeManager = $storeManager;
    }

    /**
     * @inheritdoc
     */
    public function execute(Observer $observer)
    {
        $order = $observer->getEvent()->getData('order');
        $amount = round((float) $order->getData('base_gift_cards_amount')
            - (float) $order->getData('base_gift_cards_invoiced'), 4);
        if ($amount <= 0) {
            return;
        }

        $info = (string) __('Order #%1 cancelled.', $order->getIncrementId());
        $customerId = (int) $order->getCustomerId();
        $websiteId = (int) $this->storeManager->getStore($order->getStoreId())->getWebsiteId();
        if ($customerId) {
            if ($this->storeCredit->credit($customerId, $websiteId, $amount, StoreCreditGateway::REVERTED, $info)) {
                $this->redemption->release($order, $amount);
                return;
            }
        }

        $this->redemption->giveBack($order, $amount, $info);
    }
}
