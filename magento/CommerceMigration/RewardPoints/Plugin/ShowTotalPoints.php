<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Plugin;

use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Api\CartTotalRepositoryInterface;
use Magento\Quote\Api\Data\TotalsExtensionFactory;
use Magento\Quote\Api\Data\TotalsInterface;

/**
 * Shows the reward points a cart uses in the API.
 */
class ShowTotalPoints
{
    /** @var CartRepositoryInterface */
    private CartRepositoryInterface $carts;

    /** @var TotalsExtensionFactory */
    private TotalsExtensionFactory $factory;

    /**
     * Constructor.
     *
     * @param CartRepositoryInterface $carts
     * @param TotalsExtensionFactory $factory
     */
    public function __construct(CartRepositoryInterface $carts, TotalsExtensionFactory $factory)
    {
        $this->carts = $carts;
        $this->factory = $factory;
    }

    /**
     * Runs after get().
     *
     * @param CartTotalRepositoryInterface $subject
     * @param TotalsInterface $result
     * @param int $cartId
     * @return TotalsInterface
     */
    public function afterGet(CartTotalRepositoryInterface $subject, TotalsInterface $result, $cartId)
    {
        $quote = $this->carts->getActive($cartId);
        $extension = $result->getExtensionAttributes() ?: $this->factory->create();
        $extension->setRewardPointsBalance((float) $quote->getData('reward_points_balance'));
        $extension->setRewardCurrencyAmount((float) $quote->getData('reward_currency_amount'));
        $extension->setBaseRewardCurrencyAmount((float) $quote->getData('base_reward_currency_amount'));
        $result->setExtensionAttributes($extension);

        return $result;
    }
}
