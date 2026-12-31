<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Plugin;

use CommerceMigration\CompanyCredit\Model\Payment\CompanyCredit;
use Magento\Framework\Registry;
use Magento\Sales\Block\Adminhtml\Order\Creditmemo\Create\Items;

/**
 * The credit memo button of an order paid on account says where the refund goes.
 */
class RefundScreen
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
     * Name the offline refund button.
     *
     * @param Items $items
     * @return void
     */
    public function beforeToHtml(Items $items): void
    {
        if (!$this->isOnAccount()) {
            return;
        }

        // Which of the two is the offline button depends on whether the invoice was captured online.
        $button = $items->getChildBlock('submit_offline') ?: $items->getChildBlock('submit_button');
        if ($button) {
            $button->setLabel(__('Refund to Company Credit'));
        }
    }

    /**
     * Was the order being refunded paid on account.
     *
     * @return bool
     */
    private function isOnAccount(): bool
    {
        $creditmemo = $this->registry->registry('current_creditmemo');

        return $creditmemo && $creditmemo->getOrder()->getPayment()->getMethod() === CompanyCredit::CODE;
    }
}
