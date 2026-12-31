<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Block\Cart;

use CommerceMigration\RewardPoints\Service\CartService;
use Magento\Checkout\Model\Session;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;

/**
 * The cart's reward points box.
 */
class RewardPoints extends Template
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
     * @param Context $context
     * @param CartService $cartService
     * @param Session $checkoutSession
     * @param PriceCurrencyInterface $priceCurrency
     * @param array $data
     */
    public function __construct(
        Context $context,
        CartService $cartService,
        Session $checkoutSession,
        PriceCurrencyInterface $priceCurrency,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->cartService = $cartService;
        $this->checkoutSession = $checkoutSession;
        $this->priceCurrency = $priceCurrency;
    }

    /**
     * Get the available credit in the shown currency, empty when there is none.
     *
     * @return string
     */
    public function getAvailable(): string
    {
        $base = $this->cartService->available($this->checkoutSession->getQuote());

        return $base > 0 ? $this->priceCurrency->convertAndFormat($base, false) : '';
    }

    /**
     * Whether the cart uses it.
     *
     * @return bool
     */
    public function isUsed(): bool
    {
        return (bool) $this->checkoutSession->getQuote()->getData('use_reward_points');
    }
}
