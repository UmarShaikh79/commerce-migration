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
 * Wrapping on the credit memo.
 */
class PriceTotal extends AbstractTotal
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
        $order = $creditmemo->getOrder();
        [$sum, $baseSum] = $this->wrapping->apply($creditmemo, $order, DocumentWrapping::REFUND, false);
        $creditmemo->setGrandTotal($creditmemo->getGrandTotal() + $sum);
        $creditmemo->setBaseGrandTotal($creditmemo->getBaseGrandTotal() + $baseSum);
        $creditmemo->setBaseCustomerBalanceReturnMax(
            $creditmemo->getBaseCustomerBalanceReturnMax() + $baseSum
        );
        $creditmemo->setCustomerBalanceReturnMax($creditmemo->getCustomerBalanceReturnMax() + $sum);

        return $this;
    }
}
