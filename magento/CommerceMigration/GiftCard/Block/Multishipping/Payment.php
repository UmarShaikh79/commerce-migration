<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Block\Multishipping;

use Magento\Checkout\Model\Session;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;

/**
 * Gift cards applied to an order to several addresses.
 */
class Payment extends Template
{
    /** @var \Magento\Checkout\Model\Session */
    private Session $checkoutSession;

    /** @var \Magento\Framework\Pricing\PriceCurrencyInterface */
    private PriceCurrencyInterface $priceCurrency;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Session $checkoutSession
     * @param PriceCurrencyInterface $priceCurrency
     * @param array<string,mixed> $data
     */
    public function __construct(
        Context $context,
        Session $checkoutSession,
        PriceCurrencyInterface $priceCurrency,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->checkoutSession = $checkoutSession;
        $this->priceCurrency = $priceCurrency;
    }

    /**
     * What the cards pay.
     *
     * @return float
     */
    public function getApplied(): float
    {
        return (float) $this->checkoutSession->getQuote()->getData('gift_cards_amount_used');
    }

    /**
     * The same, formatted.
     *
     * @return string
     */
    public function getFormattedApplied(): string
    {
        return (string) $this->priceCurrency->format($this->getApplied(), false);
    }
}
