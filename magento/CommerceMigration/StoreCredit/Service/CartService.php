<?php
/**
 * @package CommerceMigration_StoreCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\StoreCredit\Service;

use CommerceMigration\StoreCredit\Exception\BalanceException;
use CommerceMigration\StoreCredit\Model\Config;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Switches the use of store credit on a cart on and off.
 */
class CartService
{
    /** @var \CommerceMigration\StoreCredit\Model\Config */
    private Config $config;

    /** @var \CommerceMigration\StoreCredit\Service\BalanceService */
    private BalanceService $balanceService;

    /** @var \Magento\Quote\Api\CartRepositoryInterface */
    private CartRepositoryInterface $cartRepository;

    /** @var \Magento\Store\Model\StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /**
     * Constructor.
     *
     * @param Config $config
     * @param BalanceService $balanceService
     * @param CartRepositoryInterface $cartRepository
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(
        Config $config,
        BalanceService $balanceService,
        CartRepositoryInterface $cartRepository,
        StoreManagerInterface $storeManager
    ) {
        $this->config = $config;
        $this->balanceService = $balanceService;
        $this->cartRepository = $cartRepository;
        $this->storeManager = $storeManager;
    }

    /**
     * The credit the cart's customer has, 0 when it cannot be used.
     *
     * @param Quote $quote
     * @return float
     */
    public function available(Quote $quote): float
    {
        $customerId = (int) $quote->getCustomerId();
        $websiteId = (int) $this->storeManager->getStore($quote->getStoreId())->getWebsiteId();
        if ($customerId === 0) {
            return 0.0;
        }

        if (!$this->config->isEnabled($websiteId)) {
            return 0.0;
        }

        return $this->balanceService->get($customerId, $websiteId)->getAmount();
    }

    /**
     * Use or stop using store credit.
     *
     * @param Quote $quote
     * @param bool $use
     * @return void
     * @throws BalanceException
     */
    public function toggle(Quote $quote, bool $use): void
    {
        if ($use) {
            if ($this->available($quote) <= 0) {
                throw new BalanceException(__('You have no store credit to use.'));
            }
        }

        $quote->setData('use_customer_balance', (int) $use);
        $quote->getShippingAddress()->setCollectShippingRates(true);
        $quote->setTotalsCollectedFlag(false)->collectTotals();
        $this->cartRepository->save($quote);
    }
}
