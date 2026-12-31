<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Plugin;

use CommerceMigration\CompanyCredit\Model\Payment\CompanyCredit;
use CommerceMigration\StoreCredit\Block\Adminhtml\Creditmemo\Refund;
use Magento\Framework\Registry;

/**
 * A refund of an order paid on account goes to the company, never to store credit.
 */
class NoStoreCreditRefund
{
    /** @var Registry */
    private Registry $registry;

    /**
     * Constructor.
     *
     * @param Registry $registry
     */
    public function __construct(Registry $registry)
    {
        $this->registry = $registry;
    }

    /**
     * Hide the store credit choice.
     *
     * @param Refund $block
     * @param bool $result
     * @return bool
     */
    public function afterCanRefundToCredit(Refund $block, $result): bool
    {
        $creditmemo = $this->registry->registry('current_creditmemo');

        return $result && !($creditmemo && $creditmemo->getOrder()->getPayment()->getMethod() === CompanyCredit::CODE);
    }
}
