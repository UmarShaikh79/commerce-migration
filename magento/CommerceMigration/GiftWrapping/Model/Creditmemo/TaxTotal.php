<?php
/**
 * @package CommerceMigration_GiftWrapping
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftWrapping\Model\Creditmemo;

use CommerceMigration\GiftWrapping\Service\DocumentWrapping;
use Magento\Sales\Model\Order\Creditmemo;
use Magento\Sales\Model\Order\Creditmemo\Total\AbstractTotal;

/**
 * Tax on wrapping on the credit memo.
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
    public function collect(Creditmemo $creditmemo)
    {
        [$sum, $baseSum] = $this->wrapping->apply($creditmemo, $creditmemo->getOrder(), DocumentWrapping::REFUND, true);
        // The last document takes whatever tax is left on the order, which includes this one.
        if (!$creditmemo->isLast()) {
            $creditmemo->setTaxAmount($creditmemo->getTaxAmount() + $sum);
            $creditmemo->setBaseTaxAmount($creditmemo->getBaseTaxAmount() + $baseSum);
            $creditmemo->setGrandTotal($creditmemo->getGrandTotal() + $sum);
            $creditmemo->setBaseGrandTotal($creditmemo->getBaseGrandTotal() + $baseSum);
        }

        return $this;
    }
}
