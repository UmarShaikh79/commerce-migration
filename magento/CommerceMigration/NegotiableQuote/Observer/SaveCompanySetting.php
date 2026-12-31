<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Observer;

use CommerceMigration\NegotiableQuote\Model\ResourceModel\Quotes;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Saves the quote switch of the company form.
 */
class SaveCompanySetting implements ObserverInterface
{
    /** @var Quotes */
    private Quotes $quotes;

    /**
     * Constructor.
     *
     * @param Quotes $quotes
     */
    public function __construct(
        Quotes $quotes
    ) {
        $this->quotes = $quotes;
    }

    /**
     * React to the event.
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer)
    {
        $enabled = $observer->getEvent()->getData('request')->getParam('is_quote_enabled');
        if ($enabled === null) {
            return;
        }

        $this->quotes->enableCompany((int) $observer->getEvent()->getData('company_id'), (bool) $enabled);
    }
}
