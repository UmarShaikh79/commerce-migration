<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Observer;

use CommerceMigration\GiftCard\Service\CardIssueService;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Sales\Model\Order\Invoice;

/**
 * Once a paid invoice is stored, make the cards it paid for.
 */
class IssueOnInvoice implements ObserverInterface
{
    /** @var CardIssueService */
    private CardIssueService $issuer;

    /**
     * Constructor.
     *
     * @param CardIssueService $issuer
     */
    public function __construct(CardIssueService $issuer)
    {
        $this->issuer = $issuer;
    }

    /**
     * React to the event.
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer)
    {
        $invoice = $observer->getEvent()->getData('invoice');
        if ((int) $invoice->getState() !== Invoice::STATE_PAID) {
            return;
        }

        $this->issuer->issue($invoice->getOrder());
    }
}
