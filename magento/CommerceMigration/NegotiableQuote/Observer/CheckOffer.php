<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Observer;

use CommerceMigration\NegotiableQuote\Service\OrderGuard;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Checks the offer when the order is placed.
 */
class CheckOffer implements ObserverInterface
{
    /** @var \CommerceMigration\NegotiableQuote\Service\OrderGuard */
    private OrderGuard $guard;

    /**
     * Constructor.
     *
     * @param OrderGuard $guard
     */
    public function __construct(
        OrderGuard $guard
    ) {
        $this->guard = $guard;
    }

    /**
     * @inheritdoc
     */
    public function execute(Observer $observer)
    {
        $this->guard->check($observer->getEvent()->getData('quote'));
    }
}
