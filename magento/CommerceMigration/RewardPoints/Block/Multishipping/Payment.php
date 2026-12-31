<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Block\Multishipping;

use CommerceMigration\RewardPoints\Service\CartService;
use Magento\Checkout\Model\Session;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;

/**
 * Reward points on the billing step of an order to several addresses.
 */
class Payment extends Template
{
    /** @var \Magento\Checkout\Model\Session */
    private Session $checkoutSession;

    /** @var \CommerceMigration\RewardPoints\Service\CartService */
    private CartService $cartService;

    /** @var \Magento\Framework\Pricing\PriceCurrencyInterface */
    private PriceCurrencyInterface $priceCurrency;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Session $checkoutSession
     * @param CartService $cartService
     * @param PriceCurrencyInterface $priceCurrency
     * @param array<string,mixed> $data
     */
    public function __construct(
        Context $context,
        Session $checkoutSession,
        CartService $cartService,
        PriceCurrencyInterface $priceCurrency,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->checkoutSession = $checkoutSession;
        $this->cartService = $cartService;
        $this->priceCurrency = $priceCurrency;
    }

    /**
     * What the customer may use, in the base currency.
     *
     * @return float
     */
    public function getAvailable(): float
    {
        $quote = $this->checkoutSession->getQuote();

        return $this->cartService->available($quote);
    }

    /**
     * The same, in the store's currency.
     *
     * @return string
     */
    public function getFormattedAvailable(): string
    {
        return (string) $this->priceCurrency->convertAndFormat($this->getAvailable(), false);
    }

    /**
     * Whether the box is ticked.
     *
     * @return bool
     */
    public function isUsed(): bool
    {
        return (bool) $this->checkoutSession->getQuote()->getData('use_reward_points');
    }
}
