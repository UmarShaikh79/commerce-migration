<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Model;

use CommerceMigration\RewardPoints\Service\CartService;
use Magento\Checkout\Model\ConfigProviderInterface;
use Magento\Checkout\Model\Session;
use Magento\Framework\Pricing\PriceCurrencyInterface;

/**
 * Tells the checkout how much credit the customer has and whether the cart uses it.
 */
class CheckoutConfig implements ConfigProviderInterface
{
    /** @var \CommerceMigration\RewardPoints\Service\CartService */
    private CartService $cartService;

    /** @var \Magento\Checkout\Model\Session */
    private Session $checkoutSession;

    /** @var \Magento\Framework\Pricing\PriceCurrencyInterface */
    private PriceCurrencyInterface $priceCurrency;

    /**
     * Constructor.
     *
     * @param CartService $cartService
     * @param Session $checkoutSession
     * @param PriceCurrencyInterface $priceCurrency
     */
    public function __construct(
        CartService $cartService,
        Session $checkoutSession,
        PriceCurrencyInterface $priceCurrency
    ) {
        $this->cartService = $cartService;
        $this->checkoutSession = $checkoutSession;
        $this->priceCurrency = $priceCurrency;
    }

    /**
     * @inheritdoc
     */
    public function getConfig()
    {
        $quote = $this->checkoutSession->getQuote();
        $base = $this->cartService->available($quote);

        return ['rewardPoints' => [
            'available' => $base > 0 ? $this->priceCurrency->convertAndFormat($base, false) : '',
            'used' => (bool) $quote->getData('use_reward_points'),
        ]];
    }
}
