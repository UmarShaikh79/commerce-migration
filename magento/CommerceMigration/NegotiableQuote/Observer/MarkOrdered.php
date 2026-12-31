<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Observer;

use CommerceMigration\NegotiableQuote\Model\ResourceModel\Quotes;
use CommerceMigration\NegotiableQuote\Model\Status;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Marks the quote as ordered.
 */
class MarkOrdered implements ObserverInterface
{
    /** @var \CommerceMigration\NegotiableQuote\Model\ResourceModel\Quotes */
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
     * @inheritdoc
     */
    public function execute(Observer $observer)
    {
        $quote = $observer->getEvent()->getData('quote');
        if ($this->quotes->find((int) $quote->getId()) === []) {
            return;
        }

        $this->quotes->update((int) $quote->getId(), ['status' => Status::ORDERED]);
        $this->quotes->addHistory((int) $quote->getId(), Status::ORDERED, (int) $quote->getCustomerId(), false);
    }
}
