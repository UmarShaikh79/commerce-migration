<?php
/**
 * @package CommerceMigration_PurchaseOrder
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\PurchaseOrder\Observer;

use CommerceMigration\PurchaseOrder\Service\SubmitService;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Before an order is created: does it need approval?
 */
class HoldOrder implements ObserverInterface
{
    /** @var SubmitService */
    private SubmitService $submit;

    /**
     * Constructor.
     *
     * @param SubmitService $submit
     */
    public function __construct(
        SubmitService $submit
    ) {
        $this->submit = $submit;
    }

    /**
     * React to the event.
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer)
    {
        $this->submit->check($observer->getEvent()->getData('quote'));
    }
}
