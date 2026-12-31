<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Block\Account;

use CommerceMigration\GiftCard\Service\RedeemService;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;

/**
 * The balance check form.
 */
class Balance extends Template
{
    /** @var RedeemService */
    private RedeemService $redeemer;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param RedeemService $redeemer
     * @param array $data
     */
    public function __construct(Context $context, RedeemService $redeemer, array $data = [])
    {
        parent::__construct($context, $data);
        $this->redeemer = $redeemer;
    }

    /**
     * Tells whether it can redeem.
     *
     * @return bool
     */
    public function canRedeem(): bool
    {
        return $this->redeemer->isAvailable();
    }
}
