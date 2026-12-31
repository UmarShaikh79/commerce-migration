<?php
/**
 * @package CommerceMigration_StoreCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\StoreCredit\Model\Quote\Total;

use CommerceMigration\StoreCredit\Model\Config;
use CommerceMigration\StoreCredit\Service\BalanceService;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Quote\Api\Data\ShippingAssignmentInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address\Total;
use Magento\Quote\Model\Quote\Address\Total\AbstractTotal;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Takes store credit off what is left to pay. It only calculates: no balance changes here.
 */
class StoreCredit extends AbstractTotal
{
    /** @var \CommerceMigration\StoreCredit\Model\Config */
    private Config $config;

    /** @var \CommerceMigration\StoreCredit\Service\BalanceService */
    private BalanceService $balanceService;

    /** @var \Magento\Store\Model\StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /** @var \Magento\Framework\Pricing\PriceCurrencyInterface */
    private PriceCurrencyInterface $priceCurrency;

    /**
     * Constructor.
     *
     * @param Config $config
     * @param BalanceService $balanceService
     * @param StoreManagerInterface $storeManager
     * @param PriceCurrencyInterface $priceCurrency
     */
    public function __construct(
        Config $config,
        BalanceService $balanceService,
        StoreManagerInterface $storeManager,
        PriceCurrencyInterface $priceCurrency
    ) {
        $this->config = $config;
        $this->balanceService = $balanceService;
        $this->storeManager = $storeManager;
        $this->priceCurrency = $priceCurrency;
        $this->setCode('customerbalance');
    }

    /**
     * @inheritdoc
     */
    public function collect(Quote $quote, ShippingAssignmentInterface $shippingAssignment, Total $total)
    {
        parent::collect($quote, $shippingAssignment, $total);
        if (!$shippingAssignment->getItems()) {
            return $this;
        }

        $address = $shippingAssignment->getShipping()->getAddress();
        $elsewhere = $this->usedElsewhere($quote, $address);
        $toPay = (float) array_sum($total->getAllBaseTotalAmounts());
        $base = round(max(0.0, min($this->available($quote) - $elsewhere, $toPay)), 4);
        $amount = $base > 0 ? (float) $this->priceCurrency->convertAndRound($base, $quote->getStoreId()) : 0.0;

        $total->setTotalAmount($this->getCode(), -$amount);
        $total->setBaseTotalAmount($this->getCode(), -$base);
        $total->setData('customer_balance_amount', $amount);
        $total->setData('base_customer_balance_amount', $base);
        $address->setData('customer_balance_amount', $amount);
        $address->setData('base_customer_balance_amount', $base);

        $quoteBase = round($base + $elsewhere, 4);
        $quoteAmount = $this->priceCurrency->convertAndRound($quoteBase, $quote->getStoreId());
        $quote->setData('customer_balance_amount_used', $quoteAmount);
        $quote->setData('base_customer_bal_amount_used', $quoteBase);

        return $this;
    }

    /**
     * @inheritdoc
     */
    public function fetch(Quote $quote, Total $total)
    {
        $amount = (float) $total->getData('customer_balance_amount');
        if ($amount <= 0) {
            return [];
        }

        return ['code' => $this->getCode(), 'title' => __('Store Credit'), 'value' => -$amount];
    }

    /**
     * The credit this quote may use.
     *
     * @param Quote $quote
     * @return float
     */
    private function available(Quote $quote): float
    {
        $customerId = (int) $quote->getCustomerId();
        if (!$quote->getData('use_customer_balance')) {
            return 0.0;
        }

        if ($customerId === 0) {
            return 0.0;
        }

        $websiteId = (int) $this->storeManager->getStore($quote->getStoreId())->getWebsiteId();
        if (!$this->config->isEnabled($websiteId)) {
            return 0.0;
        }

        return $this->balanceService->get($customerId, $websiteId)->getAmount();
    }

    /**
     * What other addresses of a split order already use.
     *
     * @param Quote $quote
     * @param \Magento\Quote\Model\Quote\Address $current
     * @return float
     */
    private function usedElsewhere(Quote $quote, $current): float
    {
        $used = 0.0;
        foreach ($quote->getAllAddresses() as $address) {
            // totals are worked out address by address, so those after this one still hold the last pass
            if ($address === $current) {
                break;
            }

            if ($current->getId()) {
                if ($address->getId() === $current->getId()) {
                    break;
                }
            }

            $used += (float) $address->getData('base_customer_balance_amount');
        }

        return $used;
    }
}
