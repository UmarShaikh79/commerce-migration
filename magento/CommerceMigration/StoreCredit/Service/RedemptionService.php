<?php
/**
 * @package CommerceMigration_StoreCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\StoreCredit\Service;

use CommerceMigration\StoreCredit\Exception\BalanceException;
use Magento\Sales\Model\Order;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Takes an order's store credit from the balance, and gives it back.
 */
class RedemptionService
{
    /** @var \CommerceMigration\StoreCredit\Service\BalanceService */
    private BalanceService $balanceService;

    /** @var \Magento\Store\Model\StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /**
     * Constructor.
     *
     * @param BalanceService $balanceService
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(BalanceService $balanceService, StoreManagerInterface $storeManager)
    {
        $this->balanceService = $balanceService;
        $this->storeManager = $storeManager;
    }

    /**
     * Take the order's credit.
     *
     * @param Order $order
     * @return bool Whether anything was taken.
     * @throws BalanceException
     */
    public function take(Order $order): bool
    {
        $base = (float) $order->getData('base_customer_balance_amount');
        if ($base <= 0) {
            return false;
        }

        if (!$order->getCustomerId()) {
            throw new BalanceException(__('Sign in to pay with store credit.'));
        }

        $info = (string) __('Order #%1', $order->getIncrementId());
        $this->change($order, -$base, BalanceService::USED, $info);

        return true;
    }

    /**
     * Give credit back to the customer of an order.
     *
     * @param Order $order
     * @param float $base
     * @param int $action
     * @param string $info
     * @return void
     * @throws BalanceException
     */
    public function giveBack(Order $order, float $base, int $action, string $info): void
    {
        if ($base <= 0) {
            return;
        }

        if (!$order->getCustomerId()) {
            return;
        }

        $this->change($order, $base, $action, $info);
    }

    /**
     * Change the balance on the order's website.
     *
     * @param Order $order
     * @param float $delta
     * @param int $action
     * @param string $info
     * @return void
     * @throws BalanceException
     */
    private function change(Order $order, float $delta, int $action, string $info): void
    {
        $websiteId = (int) $this->storeManager->getStore($order->getStoreId())->getWebsiteId();
        $this->balanceService->change((int) $order->getCustomerId(), $websiteId, $delta, $action, $info);
    }
}
