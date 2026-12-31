<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Model\Quote\Total;

use CommerceMigration\RewardPoints\Service\CartService;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Quote\Api\Data\ShippingAssignmentInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address\Total;
use Magento\Quote\Model\Quote\Address\Total\AbstractTotal;

/**
 * Takes the value of reward points off what is left to pay. It only calculates: no balance changes here.
 */
class RewardPoints extends AbstractTotal
{
    /** @var \CommerceMigration\RewardPoints\Service\CartService */
    private CartService $cartService;

    /** @var \Magento\Framework\Pricing\PriceCurrencyInterface */
    private PriceCurrencyInterface $priceCurrency;

    /**
     * Constructor.
     *
     * @param CartService $cartService
     * @param PriceCurrencyInterface $priceCurrency
     */
    public function __construct(CartService $cartService, PriceCurrencyInterface $priceCurrency)
    {
        $this->cartService = $cartService;
        $this->priceCurrency = $priceCurrency;
        $this->setCode('reward');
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
        $available = $quote->getData('use_reward_points') ? $this->cartService->available($quote) : 0.0;
        $base = round(max(0.0, min($available - $elsewhere['base'], $toPay)), 4);
        $amount = $base > 0 ? (float) $this->priceCurrency->convertAndRound($base, $quote->getStoreId()) : 0.0;
        $points = $base > 0 ? $this->cartService->rate($quote)->pointsFor($base) : 0;

        $total->setTotalAmount($this->getCode(), -$amount);
        $total->setBaseTotalAmount($this->getCode(), -$base);
        foreach ([$total, $address] as $target) {
            $target->setData('reward_currency_amount', $amount);
            $target->setData('base_reward_currency_amount', $base);
            $target->setData('reward_points_balance', $points);
        }

        $quoteBase = round($base + $elsewhere['base'], 4);
        $quoteAmount = $this->priceCurrency->convertAndRound($quoteBase, $quote->getStoreId());
        $quote->setData('reward_currency_amount', $quoteAmount);
        $quote->setData('base_reward_currency_amount', $quoteBase);
        $quote->setData('reward_points_balance', $points + $elsewhere['points']);

        return $this;
    }

    /**
     * @inheritdoc
     */
    public function fetch(Quote $quote, Total $total)
    {
        $amount = (float) $total->getData('reward_currency_amount');
        if ($amount <= 0) {
            return [];
        }

        $title = __('%1 Reward Points', (int) $total->getData('reward_points_balance'));

        return ['code' => $this->getCode(), 'title' => $title, 'value' => -$amount];
    }

    /**
     * What other addresses of a split order already use.
     *
     * @param Quote $quote
     * @param \Magento\Quote\Model\Quote\Address $current
     * @return array{base: float, points: int}
     */
    private function usedElsewhere(Quote $quote, $current): array
    {
        $used = ['base' => 0.0, 'points' => 0];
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

            $used['base'] += (float) $address->getData('base_reward_currency_amount');
            $used['points'] += (int) $address->getData('reward_points_balance');
        }

        return $used;
    }
}
