<?php
/**
 * @package CommerceMigration_GiftWrapping
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftWrapping\Model\Invoice;

use CommerceMigration\GiftWrapping\Service\DocumentWrapping;
use Magento\Sales\Model\Order\Invoice;
use Magento\Sales\Model\Order\Invoice\Total\AbstractTotal;

/**
 * Tax on wrapping on the invoice.
 */
class TaxTotal extends AbstractTotal
{
    /** @var DocumentWrapping */
    private DocumentWrapping $wrapping;

    /**
     * Constructor.
     *
     * @param DocumentWrapping $wrapping
     * @param array $data
     */
    public function __construct(DocumentWrapping $wrapping, array $data = [])
    {
        parent::__construct($data);
        $this->wrapping = $wrapping;
    }

    /**
     * @inheritDoc
     */
    public function collect(Invoice $invoice)
    {
        [$sum, $baseSum] = $this->wrapping->apply($invoice, $invoice->getOrder(), DocumentWrapping::INVOICE, true);
        // The last document takes whatever tax is left on the order, which includes this one.
        if (!$invoice->isLast()) {
            $invoice->setTaxAmount($invoice->getTaxAmount() + $sum);
            $invoice->setBaseTaxAmount($invoice->getBaseTaxAmount() + $baseSum);
            $invoice->setGrandTotal($invoice->getGrandTotal() + $sum);
            $invoice->setBaseGrandTotal($invoice->getBaseGrandTotal() + $baseSum);
        }

        return $this;
    }
}
